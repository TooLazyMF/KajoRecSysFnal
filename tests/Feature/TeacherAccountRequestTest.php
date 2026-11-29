<?php

namespace Tests\Feature;

use App\Models\RosterImportState;
use App\Models\TeacherAccountRequest;
use App\Models\TeacherReference;
use App\Models\User;
use App\Notifications\TeacherAccountRequestDecision;
use App\Notifications\TeacherAccountRequestVerification;
use App\Notifications\WorkflowActivity;
use App\Services\TeacherAccountRequestService;
use App\Support\SensitiveLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TeacherAccountRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_counselors_can_view_pending_photos_before_email_verification_but_cannot_review_yet(): void
    {
        Notification::fake();
        Storage::fake('local');

        $teacherRequest = app(TeacherAccountRequestService::class)->createFromRegistration([
            'first_name' => 'A.',
            'last_name' => 'Teacher',
            'id_number' => '10009',
            'email' => 'a.teacher@example.com',
            'password' => 'TeacherPassword123',
        ], UploadedFile::fake()->create('teacher-id.png', 10, 'image/png'));
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('admin.teacher-requests.photo', $teacherRequest))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($counselor)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Awaiting email verification')
            ->assertSee('View ID photo')
            ->assertSee(route('admin.teacher-requests.photo', $teacherRequest), false)
            ->assertDontSee('Waiting for your approval')
            ->assertDontSee('Approve account');

        $this->actingAs($counselor)
            ->get(route('admin.teacher-requests.photo', $teacherRequest))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->actingAs($counselor)
            ->post(route('admin.teacher-requests.approve', $teacherRequest))
            ->assertSessionHasErrors('request');

        $teacherRequest->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($counselor)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Waiting for your approval')
            ->assertSee('Approve account')
            ->assertSee('View ID photo');
    }

    public function test_teacher_account_is_created_only_after_email_verification_and_counselor_approval(): void
    {
        Notification::fake();
        Storage::fake('local');
        $this->importTeacher('A. Teacher');
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        $this->submitRequest();

        $teacherRequest = TeacherAccountRequest::query()
            ->where('email_lookup_hash', SensitiveLookup::hash('email', 'a.teacher@example.com'))
            ->firstOrFail();
        $photoPath = $teacherRequest->id_photo_path;
        $this->assertDatabaseMissing('users', [
            'email_lookup_hash' => SensitiveLookup::hash('email', 'a.teacher@example.com'),
        ]);
        Notification::assertSentOnDemand(TeacherAccountRequestVerification::class);

        $this->actingAs($counselor)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Awaiting email verification')
            ->assertSee('View ID photo')
            ->assertSee(route('admin.teacher-requests.photo', $teacherRequest), false)
            ->assertDontSee('Waiting for your approval')
            ->assertDontSee('Approve account');
        $this->actingAs($counselor)
            ->get(route('admin.teacher-requests.photo', $teacherRequest))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
        Notification::assertSentTo(
            $counselor,
            WorkflowActivity::class,
            fn (WorkflowActivity $notification): bool => $notification->toDatabase($counselor)['message']
                === 'Teacher A. Teacher is requesting approval to open an account.'
                && $notification->toDatabase($counselor)['url']
                    === route('admin.users.index').'#teacher-account-request-'.$teacherRequest->id,
        );

        $this->actingAs($counselor)
            ->post(route('admin.teacher-requests.approve', $teacherRequest))
            ->assertSessionHasErrors('request');
        $this->assertSame(TeacherAccountRequest::PENDING, $teacherRequest->fresh()->status);

        $verificationUrl = URL::temporarySignedRoute(
            'teacher-registration.verify',
            now()->addHour(),
            ['teacherAccountRequest' => $teacherRequest->id],
        );
        $this->get($verificationUrl)
            ->assertRedirect(route('teacher.register'))
            ->assertSessionHas('status');

        $teacherRequest->refresh();
        $this->assertNotNull($teacherRequest->email_verified_at);
        $this->assertDatabaseMissing('users', [
            'email_lookup_hash' => SensitiveLookup::hash('email', 'a.teacher@example.com'),
        ]);

        $this->actingAs($counselor)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Waiting for your approval')
            ->assertSee('Approve account')
            ->assertSee(route('admin.teacher-requests.photo', $teacherRequest), false);

        $this->actingAs($counselor)
            ->get(route('admin.teacher-requests.photo', $teacherRequest))
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->actingAs($counselor)
            ->post(route('admin.teacher-requests.approve', $teacherRequest))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $teacher = User::query()
            ->where('email_lookup_hash', SensitiveLookup::hash('email', 'a.teacher@example.com'))
            ->firstOrFail();
        $this->assertSame('teacher', $teacher->role);
        $this->assertSame('A. Teacher', $teacher->name);
        $this->assertSame('10001', $teacher->id_number);
        $this->assertTrue($teacher->is_active);
        $this->assertTrue($teacher->hasVerifiedEmail());
        $this->assertTrue(Hash::check('TeacherPassword123', $teacher->password));
        $this->assertSame(TeacherAccountRequest::APPROVED, $teacherRequest->fresh()->status);
        $this->assertNull($teacherRequest->fresh()->password);
        $this->assertNull($teacherRequest->fresh()->id_photo_path);
        Storage::disk('local')->assertMissing($photoPath);
        Notification::assertSentOnDemand(TeacherAccountRequestDecision::class);

        auth()->guard('web')->logout();
        $this->post(route('login.store'), [
            'email' => 'a.teacher@example.com',
            'password' => 'TeacherPassword123',
        ])->assertRedirect(route('teacher.dashboard'));
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_declined_teacher_request_deletes_photo_notifies_teacher_and_can_be_resubmitted(): void
    {
        Notification::fake();
        Storage::fake('local');
        $this->importTeacher('A. Teacher');
        $this->submitRequest();

        $teacherRequest = TeacherAccountRequest::query()
            ->where('email_lookup_hash', SensitiveLookup::hash('email', 'a.teacher@example.com'))
            ->firstOrFail();
        $photoPath = $teacherRequest->id_photo_path;

        $this->get($this->verificationUrl($teacherRequest))
            ->assertRedirect(route('teacher.register'));

        $counselor = User::factory()->create(['role' => 'guidance_counselor']);
        $this->actingAs($counselor)
            ->post(route('admin.teacher-requests.decline', $teacherRequest), [
                'decision_message' => 'Please upload a clearer ID photo.',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $teacherRequest->refresh();
        $this->assertSame(TeacherAccountRequest::DECLINED, $teacherRequest->status);
        $this->assertSame('Please upload a clearer ID photo.', $teacherRequest->decision_message);
        $this->assertNull($teacherRequest->password);
        $this->assertNull($teacherRequest->id_photo_path);
        Storage::disk('local')->assertMissing($photoPath);
        Notification::assertSentOnDemand(TeacherAccountRequestDecision::class);

        auth()->guard('web')->logout();
        $this->submitRequest();

        $teacherRequest->refresh();
        $this->assertSame(TeacherAccountRequest::PENDING, $teacherRequest->status);
        $this->assertNull($teacherRequest->email_verified_at);
        $this->assertNotNull($teacherRequest->id_photo_path);
        $this->assertTrue(Hash::check('TeacherPassword123', $teacherRequest->password));
    }

    public function test_teacher_request_rejects_non_numeric_teacher_ids(): void
    {
        Notification::fake();
        Storage::fake('local');
        $this->importTeacher('A. Teacher');

        $this->from(route('teacher.register'))
            ->post(route('teacher.register.store'), [
                'teacher_name' => 'A. Teacher',
                'teacher_id' => 'TEACHER-001',
                'email' => 'invalid-id@example.com',
                'id_photo' => $this->fakeIdPhoto(),
                'password' => 'TeacherPassword123',
                'password_confirmation' => 'TeacherPassword123',
            ])
            ->assertRedirect(route('teacher.register'))
            ->assertSessionHasErrors('teacher_id');

        $this->assertDatabaseMissing('teacher_account_requests', [
            'email_lookup_hash' => SensitiveLookup::hash('email', 'invalid-id@example.com'),
        ]);
        Notification::assertNothingSent();
    }

    public function test_counselors_receive_teacher_account_request_details(): void
    {
        Notification::fake();
        Storage::fake('local');
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        $teacherRequest = app(TeacherAccountRequestService::class)->createFromRegistration([
            'first_name' => 'Taylor',
            'middle_initial' => null,
            'last_name' => 'Teacher',
            'name_extension' => null,
            'email' => 'taylor.teacher@example.com',
            'id_number' => '12345',
            'password' => 'TeacherPassword123',
        ], $this->fakeIdPhoto());

        Notification::assertSentTo(
            $counselor,
            WorkflowActivity::class,
            fn (WorkflowActivity $notification): bool => $notification->toDatabase($counselor)['message']
                === 'Teacher Taylor Teacher is requesting approval to open an account.'
                && $notification->toDatabase($counselor)['url']
                    === route('admin.users.index').'#teacher-account-request-'.$teacherRequest->id,
        );
    }

    private function importTeacher(string $name): void
    {
        TeacherReference::create([
            'name' => $name,
            'name_lookup_hash' => SensitiveLookup::hash('name', TeacherReference::normalizeName($name)),
        ]);
        RosterImportState::markImported(RosterImportState::TEACHERS);
    }

    private function submitRequest(): void
    {
        $this->post(route('teacher.register.store'), [
            'teacher_name' => 'A. Teacher',
            'teacher_id' => '10001',
            'email' => 'a.teacher@example.com',
            'id_photo' => $this->fakeIdPhoto(),
            'password' => 'TeacherPassword123',
            'password_confirmation' => 'TeacherPassword123',
        ])->assertRedirect(route('teacher.register'))
            ->assertSessionHasNoErrors();
    }

    private function verificationUrl(TeacherAccountRequest $teacherRequest): string
    {
        return URL::temporarySignedRoute(
            'teacher-registration.verify',
            now()->addHour(),
            ['teacherAccountRequest' => $teacherRequest->id],
        );
    }

    private function fakeIdPhoto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'teacher-id.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r3sAAAAASUVORK5CYII=', true),
        );
    }
}
