<?php

namespace Tests\Feature;

use App\Models\TeacherAccountRequest;
use App\Models\User;
use App\Notifications\EmailOtp;
use App\Notifications\TeacherAccountRequestDecision;
use App\Notifications\WorkflowActivity;
use App\Services\TeacherAccountRequestService;
use App\Support\SensitiveLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherAccountRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_counselors_can_review_and_classify_pending_photos_before_email_verification(): void
    {
        Notification::fake();
        Storage::fake('local');

        $photo = UploadedFile::fake()->create('teacher-id.png', 10, 'image/png');
        $expectedPhotoContents = file_get_contents($photo->getRealPath());
        $teacherRequest = app(TeacherAccountRequestService::class)->createFromRegistration([
            'first_name' => 'A.',
            'last_name' => 'Teacher',
            'id_number' => '10009',
            'email' => 'a.teacher@example.com',
            'password' => 'TeacherPassword123',
        ], $photo);
        $this->assertNull($teacherRequest->id_photo_path);
        $this->assertNotNull($teacherRequest->id_photo_contents);
        $this->assertSame($expectedPhotoContents, Crypt::decryptString($teacherRequest->id_photo_contents));
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('admin.teacher-requests.photo', $teacherRequest))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($counselor)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Account requests')
            ->assertSee('Waiting for your approval')
            ->assertSee('View ID photo')
            ->assertSee(route('admin.teacher-requests.photo', $teacherRequest), false)
            ->assertSee('data-teacher-photo-preview', false)
            ->assertSee('id="teacher-photo-preview"', false)
            ->assertSee('Approve as student')
            ->assertSee('Approve as teacher')
            ->assertDontSee('Awaiting email verification');

        $this->actingAs($counselor)
            ->get(route('admin.teacher-requests.photo', $teacherRequest))
            ->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertContent($expectedPhotoContents);

        $this->actingAs($counselor)
            ->post(route('admin.teacher-requests.approve', $teacherRequest), ['account_role' => ''])
            ->assertSessionHasErrors('account_role');
    }

    public function test_missing_legacy_photo_is_shown_as_an_unavailable_modal_state(): void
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
        $teacherRequest->forceFill([
            'id_photo_contents' => null,
            'id_photo_path' => 'teacher-account-requests/lost-id.png',
        ])->save();
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        $this->actingAs($counselor)
            ->get(route('admin.teacher-requests.photo', $teacherRequest))
            ->assertNotFound();

        $this->actingAs($counselor)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('This photo is no longer available. Ask the teacher to submit a new request.');
    }

    public function test_approval_clears_the_database_photo_contents(): void
    {
        Notification::fake();
        $teacherRequest = app(TeacherAccountRequestService::class)->createFromRegistration([
            'first_name' => 'A.',
            'last_name' => 'Teacher',
            'id_number' => '10009',
            'email' => 'a.teacher@example.com',
            'password' => 'TeacherPassword123',
        ], UploadedFile::fake()->create('teacher-id.png', 10, 'image/png'));
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        $this->actingAs($counselor)
            ->post(route('admin.teacher-requests.approve', $teacherRequest), ['account_role' => 'teacher', 'counselor_password' => 'password'])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame(TeacherAccountRequest::APPROVED, $teacherRequest->fresh()->status);
        $this->assertNull($teacherRequest->fresh()->id_photo_contents);
        $this->assertNull($teacherRequest->fresh()->email_verified_at);
        $this->assertSame('teacher', $teacherRequest->fresh()->user->role);
        $this->assertFalse($teacherRequest->fresh()->user->hasVerifiedEmail());
        Notification::assertSentTo($teacherRequest->fresh()->user, EmailOtp::class);
    }

    public function test_student_request_can_be_approved_and_email_verification_is_required_after_login(): void
    {
        Notification::fake();
        $teacherRequest = app(TeacherAccountRequestService::class)->createFromRegistration([
            'first_name' => 'A.',
            'last_name' => 'Student',
            'id_number' => '10009',
            'gender' => 'female',
            'email' => 'a.student@example.com',
            'password' => 'StudentPassword123',
        ], UploadedFile::fake()->create('student-id.png', 10, 'image/png'));
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        $this->actingAs($counselor)
            ->post(route('admin.teacher-requests.approve', $teacherRequest), ['account_role' => 'student', 'counselor_password' => 'password'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $student = User::query()
            ->where('email_lookup_hash', SensitiveLookup::hash('email', 'a.student@example.com'))
            ->firstOrFail();
        $this->assertSame('student', $student->role);
        $this->assertSame('female', $student->gender);
        $this->assertFalse($student->hasVerifiedEmail());
        $this->assertSame(TeacherAccountRequest::APPROVED, $teacherRequest->fresh()->status);
        $this->assertNull($teacherRequest->fresh()->id_photo_contents);
        $this->assertTrue(Hash::check('StudentPassword123', $student->password));
        Notification::assertSentTo($student, EmailOtp::class);
        Notification::assertSentOnDemand(TeacherAccountRequestDecision::class);

        $verification = Notification::sent($student, EmailOtp::class)->first();
        preg_match('/\b\d{6}\b/', $verification->toMail($student)->introLines[1], $matches);

        auth()->guard('web')->logout();
        $this->post(route('login.root'), [
            'email' => 'a.student@example.com',
            'password' => 'StudentPassword123',
        ])->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($student);
        $this->get(route('student.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->post(route('verification.otp.verify'), ['otp' => $matches[0]])
            ->assertRedirect(route('student.dashboard', absolute: false).'?verified=1');
        $this->assertTrue($student->fresh()->hasVerifiedEmail());
    }

    public function test_declined_account_request_deletes_photo_and_can_be_resubmitted(): void
    {
        Notification::fake();
        Storage::fake('local');
        $requestDetails = [
            'first_name' => 'A.',
            'last_name' => 'Teacher',
            'id_number' => '10001',
            'gender' => 'female',
            'email' => 'a.teacher@example.com',
            'password' => 'TeacherPassword123',
        ];
        $teacherRequest = app(TeacherAccountRequestService::class)
            ->createFromRegistration($requestDetails, $this->fakeIdPhoto());
        $photoPath = $teacherRequest->id_photo_path;

        $counselor = User::factory()->create(['role' => 'guidance_counselor']);
        $this->actingAs($counselor)
            ->post(route('admin.teacher-requests.decline', $teacherRequest), [
                'decision_message' => 'Please upload a clearer ID photo.',
                'counselor_password' => 'password',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status');

        $teacherRequest->refresh();
        $this->assertSame(TeacherAccountRequest::DECLINED, $teacherRequest->status);
        $this->assertSame('Please upload a clearer ID photo.', $teacherRequest->decision_message);
        $this->assertNull($teacherRequest->password);
        $this->assertNull($teacherRequest->id_photo_path);
        $this->assertNull($teacherRequest->id_photo_contents);
        if (is_string($photoPath)) {
            Storage::disk('local')->assertMissing($photoPath);
        }
        Notification::assertSentOnDemand(TeacherAccountRequestDecision::class);

        auth()->guard('web')->logout();
        $resubmittedRequest = app(TeacherAccountRequestService::class)
            ->createFromRegistration($requestDetails, $this->fakeIdPhoto());

        $teacherRequest->refresh();
        $this->assertSame($teacherRequest->id, $resubmittedRequest->id);
        $this->assertSame(TeacherAccountRequest::PENDING, $teacherRequest->status);
        $this->assertNull($teacherRequest->email_verified_at);
        $this->assertNotNull($teacherRequest->id_photo_contents);
        $this->assertTrue(Hash::check('TeacherPassword123', $teacherRequest->password));
    }

    public function test_counselors_receive_account_request_details(): void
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
            'gender' => 'female',
            'password' => 'TeacherPassword123',
        ], $this->fakeIdPhoto());

        Notification::assertSentTo(
            $counselor,
            WorkflowActivity::class,
            fn (WorkflowActivity $notification): bool => $notification->toDatabase($counselor)['message']
                === 'Taylor Teacher is requesting an account. Review the ID photo and approve as a student or teacher.'
                && $notification->toDatabase($counselor)['url']
                    === route('admin.users.index').'#teacher-account-request-'.$teacherRequest->id,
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
