<?php

namespace Tests\Feature\Auth;

use App\Models\RosterImportState;
use App\Models\StudentReference;
use App\Models\TeacherAccountRequest;
use App\Models\User;
use App\Notifications\EmailOtp;
use App\Services\PendingRegistrationService;
use App\Support\SensitiveLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Features;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertRedirect(route('home', ['panel' => 'register']));

        $this->get(route('home', ['panel' => 'register']))
            ->assertOk()
            ->assertSee('data-mode="register"', false)
            ->assertSee('Student ID')
            ->assertSee('Gender')
            ->assertSee('Use an email address you can access. We will send a verification code; verify it to use your account.')
            ->assertSee('id="student-registration-unavailable-modal"', false)
            ->assertSee('data-return-to-login', false)
            ->assertSee('The guidance counselor has not imported the student list yet.');
    }

    public function test_welcome_page_displays_embedded_login_and_registration_panels(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-mode="welcome"', false)
            ->assertSee(route('login.root'), false)
            ->assertSee(route('register.store'), false)
            ->assertSee('data-auth-view="login"', false)
            ->assertSee('Sign in with a passkey')
            ->assertDontSee('share_location')
            ->assertDontSee('navigator.geolocation')
            ->assertSee('data-contact-content', false)
            ->assertSee('data-about-content', false)
            ->assertSee('data-welcome-content', false)
            ->assertSee('data-show-panel="contact"', false)
            ->assertSee('data-show-panel="about"', false)
            ->assertSee('data-show-panel="login"', false)
            ->assertSee('data-show-panel="register"', false)
            ->assertSee('Contact Us')
            ->assertSee('About Us')
            ->assertSee('What is KajoRec?')
            ->assertSee('Our Purpose')
            ->assertSee('Our Goals')
            ->assertSee('Who Can Use KajoRec?')
            ->assertSee('Students and Teachers')
            ->assertSee('mailto:kajorec@gmail.com')
            ->assertSee('name="_welcome_panel" value="register"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Use an email address you can access. We will send a verification code; verify it to use your account.')
            ->assertSee('aria-controls="login-password"', false)
            ->assertSee('aria-controls="register-password"', false)
            ->assertSee('aria-controls="register-password-confirmation"', false)
            ->assertSee('data-loading-spinner', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('The guidance counselor has not imported the student list yet.')
            ->assertSee('Teacher requests are reviewed by the guidance counselor after you submit the form.')
            ->assertSee(route('teacher.register'), false)
            ->assertSee('--primary: #09ba44;', false)
            ->assertSee('@media (prefers-color-scheme: dark)', false)
            ->assertSee('--primary: #20783e;', false)
            ->assertSee('name="theme-color" content="#09ba44"', false)
            ->assertSee('name="theme-color" content="#20783e"', false)
            ->assertSee('class="sticky top-0 z-50 border-b border-gray-200 bg-white"', false)
            ->assertSee('body.welcome-shell > header', false)
            ->assertSee('width: min(1180px, 100%);', false)
            ->assertSee('.page[data-mode="contact"] .form-panel,', false)
            ->assertSee('display: none;', false)
            ->assertSee('.page[data-mode="contact"] .welcome-panel,', false)
            ->assertSee('.page[data-mode="about"] .about-content {', false)
            ->assertSee('.page[data-mode="about"] .form-panel', false)
            ->assertSee('.page[data-mode="welcome"] .form-panel', false)
            ->assertSee('.page[data-mode="login"] .welcome-panel,', false)
            ->assertSee('showWelcomeView()', false);
    }

    public function test_registration_errors_return_to_the_registration_panel_on_the_welcome_page(): void
    {
        $response = $this->from(route('home'))->post(route('register.store'), [
            '_welcome_panel' => 'register',
            'first_name' => '',
            'last_name' => '',
            'id_number' => '',
            'gender' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertRedirect(route('home'))
            ->assertSessionHasErrors(['first_name', 'last_name', 'id_number', 'gender', 'email', 'password']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-mode="register"', false);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();
        $this->createStudentReference('1001', 'John Doe', 'male');

        $response = $this->post(route('register.store'), [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'id_number' => '1001',
            'gender' => 'male',
            'email' => 'test@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('home', absolute: false));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email_lookup_hash' => SensitiveLookup::hash('email', 'test@example.com')]);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="registration-verification-modal"', false)
            ->assertSee('class="registration-verification-dialog"', false)
            ->assertSee('Verify your email')
            ->assertSee('test@example.com')
            ->assertSee('Your registration is pending. Verify your email address to activate your account.')
            ->assertSee('name="otp"', false)
            ->assertSee('Resend code')
            ->assertSee('Cancel registration')
            ->assertSee('prefers-color-scheme: dark');
        Notification::assertSentOnDemand(EmailOtp::class);
    }

    public function test_teacher_photo_prompt_only_appears_after_registration_misses_the_student_list(): void
    {
        RosterImportState::markImported(RosterImportState::STUDENTS);

        $this->get(route('home', ['panel' => 'register']))
            ->assertOk()
            ->assertDontSee('Verification photo')
            ->assertDontSee('Faculty verification');

        $registration = [
            '_welcome_panel' => 'register',
            'first_name' => 'Faculty',
            'last_name' => 'Member',
            'id_number' => '90001',
            'gender' => 'female',
            'email' => 'faculty.member@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ];

        $this->from(route('home'))
            ->post(route('register.store'), $registration)
            ->assertRedirect(route('home'))
            ->assertSessionHas('show_teacher_verification_modal', true);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-mode="register"', false)
            ->assertSee('data-teacher-verification-modal', false)
            ->assertSee('Faculty verification')
            ->assertDontSee('teacher-request-password')
            ->assertSee('formnovalidate', false)
            ->assertSee('What happens next?');

        $this->from(route('home'))
            ->post(route('register.store'), [
                ...$registration,
                'password' => '',
                'password_confirmation' => '',
                'teacher_request_confirmation' => '1',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHas('show_teacher_verification_modal', true)
            ->assertSessionHasErrors('verification_photo');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Verification photo')
            ->assertSee('What happens next?')
            ->assertSee('data-teacher-submit-status', false)
            ->assertSee('is required');
        $this->assertDatabaseMissing('users', ['email' => 'faculty.member@example.com']);
    }

    public function test_teacher_account_request_submission_shows_a_counselor_review_confirmation(): void
    {
        Notification::fake();
        Storage::fake('local');
        RosterImportState::markImported(RosterImportState::STUDENTS);

        $registration = [
            '_welcome_panel' => 'register',
            'first_name' => 'Faculty',
            'last_name' => 'Member',
            'id_number' => '90002',
            'gender' => 'female',
            'email' => 'faculty.request@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ];

        $this->from(route('home', ['panel' => 'register']))
            ->post(route('register.store'), $registration)
            ->assertRedirect(route('home', ['panel' => 'register'], absolute: false))
            ->assertSessionHas('show_teacher_verification_modal', true);

        $response = $this->from(route('home', ['panel' => 'register']))
            ->post(route('register.store'), [
                ...$registration,
                'password' => '',
                'password_confirmation' => '',
                'teacher_request_confirmation' => '1',
                'verification_photo' => UploadedFile::fake()->create('faculty-id.png', 10, 'image/png'),
            ]);

        $response->assertRedirect(route('home', ['panel' => 'register'], absolute: false))
            ->assertSessionHas('teacher_account_request_submitted', true)
            ->assertSessionHas(
                'status',
                "Your request to open an account has been sent to the counselor. Please verify your email if prompted, then wait for the result. The counselor's decision will be sent to this email address."
            );

        $teacherRequest = TeacherAccountRequest::query()
            ->where('email_lookup_hash', SensitiveLookup::hash('email', 'faculty.request@example.com'))
            ->firstOrFail();
        $this->assertSame(TeacherAccountRequest::PENDING, $teacherRequest->status);
        $this->assertTrue(password_verify('RegistrationPass123', $teacherRequest->password));

        $this->get(route('home', ['panel' => 'register']))
            ->assertOk()
            ->assertSee('Request submitted')
            ->assertSee('Your request to open an account has been sent to the counselor.');
    }

    public function test_duplicate_teacher_account_request_keeps_verification_modal_open_with_an_error(): void
    {
        Notification::fake();
        Storage::fake('local');
        RosterImportState::markImported(RosterImportState::STUDENTS);

        $registration = [
            '_welcome_panel' => 'register',
            'first_name' => 'Faculty',
            'last_name' => 'Member',
            'id_number' => '90003',
            'gender' => 'female',
            'email' => 'faculty.duplicate@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ];

        $this->post(route('register.store'), $registration)
            ->assertSessionHas('show_teacher_verification_modal', true);

        $this->post(route('register.store'), [
            ...$registration,
            'password' => '',
            'password_confirmation' => '',
            'teacher_request_confirmation' => '1',
            'verification_photo' => UploadedFile::fake()->create('faculty-id.png', 10, 'image/png'),
        ])
            ->assertRedirect(route('home', ['panel' => 'register'], absolute: false))
            ->assertSessionHas('teacher_account_request_submitted', true);

        $this->post(route('register.store'), $registration)
            ->assertSessionHas('show_teacher_verification_modal', true);

        $this->from(route('home', ['panel' => 'register']))
            ->post(route('register.store'), [
                ...$registration,
                'password' => '',
                'password_confirmation' => '',
                'teacher_request_confirmation' => '1',
                'verification_photo' => UploadedFile::fake()->create('faculty-id.png', 10, 'image/png'),
            ])
            ->assertRedirect(route('home', ['panel' => 'register'], absolute: false))
            ->assertSessionHas('show_teacher_verification_modal', true)
            ->assertSessionHasErrors('email');

        $this->get(route('home', ['panel' => 'register']))
            ->assertOk()
            ->assertSee('data-teacher-verification-modal', false)
            ->assertSee('A teacher account request already exists for these credentials.');
    }

    public function test_student_registration_rejects_non_numeric_ids(): void
    {
        Notification::fake();
        $this->createStudentReference('1008', 'Jane Doe', 'female');

        $this->from(route('home'))
            ->post(route('register.store'), [
                'first_name' => 'Jane',
                'last_name' => 'Doe',
                'id_number' => '10A8',
                'gender' => 'female',
                'email' => 'numeric-id@example.com',
                'password' => 'RegistrationPass123',
                'password_confirmation' => 'RegistrationPass123',
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('id_number');

        $this->assertDatabaseMissing('users', [
            'email_lookup_hash' => SensitiveLookup::hash('email', 'numeric-id@example.com'),
        ]);
        Notification::assertNothingSent();
    }

    public function test_production_registration_rejects_a_log_mailer(): void
    {
        $originalEnvironment = $this->app['env'];
        $originalMailer = config('mail.default');
        $this->app['env'] = 'production';
        config(['mail.default' => 'log']);

        try {
            $request = Request::create('/');
            $request->setLaravelSession(app('session')->driver());

            app(PendingRegistrationService::class)->begin($request, [
                'email' => 'log-mailer@example.com',
                'password' => 'password',
            ]);
            $this->fail('A production log mailer must not be accepted for registration OTP delivery.');
        } catch (TransportException $exception) {
            $this->assertStringContainsString('real mail transport', $exception->getMessage());
        } finally {
            $this->app['env'] = $originalEnvironment;
            config(['mail.default' => $originalMailer]);
        }
    }

    public function test_new_users_are_authenticated_only_after_email_verification(): void
    {
        Notification::fake();
        $this->createStudentReference('1002', 'Jane Doe', 'female');

        $this->get(route('home', ['panel' => 'register']))
            ->assertOk()
            ->assertDontSee('id="student-registration-unavailable-modal"', false);

        $this->post(route('register.store'), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'id_number' => '1002',
            'gender' => 'female',
            'email' => 'jane@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email_lookup_hash' => SensitiveLookup::hash('email', 'jane@example.com')]);
        $code = $this->registrationOtpCode('jane@example.com');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="registration-verification-modal"', false);
        $this->from(route('home'))
            ->post(route('verification.otp.verify'), [
                'otp' => $code,
            ])
            ->assertRedirect(route('student.dashboard', absolute: false).'?verified=1');

        $user = User::where('email_lookup_hash', SensitiveLookup::hash('email', 'jane@example.com'))->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_invalid_registration_code_keeps_the_verification_modal_open(): void
    {
        Notification::fake();
        $this->createStudentReference('1003', 'Verify Later', 'male');

        $this->post(route('register.store'), [
            'first_name' => 'Verify',
            'last_name' => 'Later',
            'id_number' => '1003',
            'gender' => 'male',
            'email' => 'verify-later@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ])->assertRedirect(route('home', absolute: false));

        $code = $this->registrationOtpCode('verify-later@example.com');
        $invalidCode = $code === '999999' ? '000000' : '999999';

        $this->from(route('home'))
            ->post(route('verification.otp.verify'), [
                'otp' => $invalidCode,
            ])
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('otp');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="registration-verification-modal"', false);
        $this->assertDatabaseMissing('users', ['email_lookup_hash' => SensitiveLookup::hash('email', 'verify-later@example.com')]);
    }

    public function test_registration_activation_does_not_require_location_data(): void
    {
        Notification::fake();
        $this->createStudentReference('1005', 'No Location Required', 'female');

        $this->post(route('register.store'), [
            'first_name' => 'No Location',
            'last_name' => 'Required',
            'id_number' => '1005',
            'gender' => 'female',
            'email' => 'no-location-required@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ])->assertRedirect(route('home', absolute: false));

        $code = $this->registrationOtpCode('no-location-required@example.com');
        $this->from(route('home'))
            ->post(route('verification.otp.verify'), ['otp' => $code])
            ->assertRedirect(route('student.dashboard', absolute: false).'?verified=1');

        $user = User::where('email_lookup_hash', SensitiveLookup::hash('email', 'no-location-required@example.com'))->firstOrFail();
        $log = $user->accountSessionLogs()->sole();
        $this->assertNotNull($log->logged_in_at);
        $this->assertNull(DB::table('account_session_logs')->where('id', $log->id)->value('latitude'));
        $this->assertNull(DB::table('account_session_logs')->where('id', $log->id)->value('longitude'));
    }

    public function test_registration_after_logout_does_not_restore_the_previous_account(): void
    {
        Notification::fake();
        $this->createStudentReference('1004', 'New Student', 'male');

        $previousUser = User::factory()->create();
        $this->actingAs($previousUser)->post(route('logout'));
        $this->assertGuest();

        $this->post(route('register.store'), [
            'first_name' => 'New',
            'last_name' => 'Student',
            'id_number' => '1004',
            'gender' => 'male',
            'email' => 'new@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email_lookup_hash' => SensitiveLookup::hash('email', 'new@example.com')]);
    }

    public function test_canceling_email_verification_deletes_the_pending_registration(): void
    {
        Notification::fake();
        $this->createStudentReference('1005', 'Cancel Registration', 'female');

        $this->post(route('register.store'), [
            'first_name' => 'Cancel',
            'last_name' => 'Registration',
            'id_number' => '1005',
            'gender' => 'female',
            'email' => 'cancel@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertDatabaseMissing('users', ['email_lookup_hash' => SensitiveLookup::hash('email', 'cancel@example.com')]);

        $this->post(route('registration.cancel'))
            ->assertRedirect(route('home', absolute: false))
            ->assertSessionHas('status', 'Email verification cancelled. Your details are still here; submit the form when you are ready to try again.');

        $this->assertDatabaseMissing('users', ['email_lookup_hash' => SensitiveLookup::hash('email', 'cancel@example.com')]);
        $this->assertGuest();
        $cancelledPage = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Email verification cancelled.')
            ->assertDontSee('id="registration-verification-modal"', false);
        $cancelledPage->assertSee('name="first_name" type="text" value="Cancel"', false);
        $cancelledPage->assertSee('value="Registration"', false)
            ->assertSee('value="1005"', false)
            ->assertSee('value="cancel@example.com"', false);
        $cancelledPage->assertDontSee('value="password"', false);

        $verifiedUser = User::factory()->create(['email' => 'verified@example.com']);
        $this->post(route('registration.cancel'))
            ->assertRedirect(route('home', absolute: false))
            ->assertSessionHasErrors('registration');

        $this->assertDatabaseHas('users', ['id' => $verifiedUser->id]);
    }

    public function test_registration_is_blocked_until_the_student_list_is_imported(): void
    {
        $this->from(route('home'))->post(route('register.store'), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'id_number' => '1006',
            'gender' => 'female',
            'email' => 'jane.no-roster@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ])->assertRedirect(route('home'))
            ->assertSessionHasErrors([
                'id_number' => 'The guidance counselor has not imported the student list yet. Registration will be available after the student list is imported.',
            ]);

        $this->assertDatabaseMissing('users', [
            'email_lookup_hash' => SensitiveLookup::hash('email', 'jane.no-roster@example.com'),
        ]);
    }

    public function test_legacy_student_rows_do_not_enable_registration_without_a_new_import(): void
    {
        Notification::fake();
        StudentReference::create([
            'id_number' => '1007',
            'name' => 'Jane Doe',
            'gender' => 'female',
        ]);

        $this->get(route('register'))
            ->assertRedirect(route('home', ['panel' => 'register']));

        $this->get(route('home', ['panel' => 'register']))
            ->assertOk()
            ->assertSee('data-mode="register"', false)
            ->assertSee('The guidance counselor has not imported the student list yet.');

        $this->from(route('home'))->post(route('register.store'), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'id_number' => '1007',
            'gender' => 'female',
            'email' => 'legacy@example.com',
            'password' => 'RegistrationPass123',
            'password_confirmation' => 'RegistrationPass123',
        ])->assertRedirect(route('home'))
            ->assertSessionHasErrors('id_number');

        Notification::assertNothingSent();
        $this->assertFalse(RosterImportState::isImported(RosterImportState::STUDENTS));
    }

    private function createStudentReference(string $idNumber, string $name, string $gender): void
    {
        StudentReference::create([
            'id_number' => $idNumber,
            'name' => $name,
            'gender' => $gender,
        ]);
        RosterImportState::markImported(RosterImportState::STUDENTS);
    }

    private function registrationOtpCode(string $email): string
    {
        $notifiable = (new AnonymousNotifiable)->route('mail', $email);
        $notification = Notification::sent($notifiable, EmailOtp::class)->first();

        $this->assertInstanceOf(EmailOtp::class, $notification);
        preg_match('/\b\d{6}\b/', $notification->toMail($notifiable)->introLines[1], $matches);
        $this->assertArrayHasKey(0, $matches);

        return $matches[0];
    }
}
