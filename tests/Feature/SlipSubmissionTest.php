<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\SlipAssignment;
use App\Models\SlipSubmission;
use App\Models\StudentReference;
use App\Models\User;
use App\Notifications\WorkflowActivity;
use App\Support\SlipCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SlipSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_referral_notifies_guidance_and_student_with_the_cause_and_submission_link(): void
    {
        Notification::fake();
        Storage::fake('local');
        $teacher = User::factory()->create(['name' => 'Alex Teacher', 'role' => 'teacher']);
        $student = User::factory()->create(['name' => 'Jamie Student', 'role' => 'student']);
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        $referral = $this->sendTeacherReferral($teacher, $student);
        $submission = $referral->slipSubmission;

        Notification::assertSentTo(
            $counselor,
            WorkflowActivity::class,
            fn (WorkflowActivity $notification): bool => $notification->toDatabase($counselor)['message']
                === 'Teacher Alex Teacher sent a referral for Jamie Student. Cause: Class Attendance.',
        );
        Notification::assertSentTo(
            $student,
            WorkflowActivity::class,
            fn (WorkflowActivity $notification): bool => $notification->toDatabase($student)['message']
                === 'Your teacher, Alex Teacher, sent a referral for you. Cause: Class Attendance.'
                && $notification->toDatabase($student)['url'] === route('slips.submissions.show', $submission),
        );
    }

    public function test_client_information_form_prefills_and_locks_imported_student_details(): void
    {
        Notification::fake();
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);
        $student = User::factory()->create([
            'name' => 'Ada Byron',
            'id_number' => 'CIF-1001',
            'gender' => 'female',
            'role' => 'student',
        ]);
        StudentReference::create([
            'id_number' => 'CIF-1001',
            'name' => 'Ada Lovelace Byron',
            'gender' => 'female',
            'course' => 'BSIT',
            'year' => '3',
            'source_data' => [
                'First Name' => 'Ada',
                'Middle Name' => 'Lovelace',
                'Last Name' => 'Byron',
                'Contact Number' => '09123456789',
            ],
        ]);
        $assignment = SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'qf-bo-oss-04-client-information-form',
        ]);

        $response = $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $assignment))
            ->assertOk()
            ->assertSee('09123456789')
            ->assertSee('Ada')
            ->assertSee('Lovelace')
            ->assertSee('Byron')
            ->assertSee('BSIT 3');
        foreach (['last_name', 'first_name', 'middle_name', 'student_id', 'course_year', 'email', 'contact_number'] as $field) {
            $this->assertMatchesRegularExpression(
                '/<input\b(?=[^>]*\bid="'.$field.'")(?=[^>]*\breadonly\b)[^>]*>/s',
                $response->getContent(),
                "The {$field} field should be read-only when populated from the student record."
            );
        }

        $details = [];
        foreach (SlipCatalog::all()['qf-bo-oss-04-client-information-form']['groups'] as $group) {
            foreach ($group['fields'] as $field) {
                if ($field['type'] === 'checkboxes') {
                    $details[$field['key']] = $field['required']
                        ? [array_key_first($field['options'])]
                        : [];
                } elseif ($field['required']) {
                    $details[$field['key']] = $field['type'] === 'textarea' ? 'Student answer' : 'Forged value';
                }
            }
        }
        $details['course'] = 'BSIT';
        $details['year_level'] = '3';
        $details['college'] = 'CAT';
        $details['contact_number'] = '09876543210';

        $response = $this->actingAs($student)
            ->post(route('assigned-slips.submit', $assignment), ['details' => $details])
            ->assertSessionHasNoErrors();

        Notification::assertNotSentTo($student, WorkflowActivity::class);
        Notification::assertNotSentTo($teacher, WorkflowActivity::class);
        Notification::assertNotSentTo($counselor, WorkflowActivity::class);

        $submission = SlipSubmission::query()->where('user_id', $student->id)->firstOrFail();
        $response->assertRedirect(route('slips.submissions.show', $submission));
        $this->actingAs($student)
            ->get(route('slips.submissions.show', $submission))
            ->assertOk()
            ->assertSee('Client Information Form Saved')
            ->assertSee('It does not need counselor approval.')
            ->assertSee('Return to profile');
        $this->assertSame('approved', $submission->review_status);
        $this->assertNull($submission->approved_by);
        $this->assertNotNull($submission->approved_at);
        $this->assertSame('approved', $assignment->fresh()->status);
        $this->assertNull($assignment->fresh()->approved_by);
        $this->assertSame('Ada', $submission->data['first_name']);
        $this->assertSame('Lovelace', $submission->data['middle_name']);
        $this->assertSame('Byron', $submission->data['last_name']);
        $this->assertSame('CIF-1001', $submission->data['student_id']);
        $this->assertSame('Female', $submission->data['sex']);
        $this->assertSame('BSIT 3', $submission->data['course_year']);
        $this->assertSame('09123456789', $submission->data['contact_number']);
        $this->assertSame('Student answer', $submission->data['address']);

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertDontSee('CIF-1001');

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.approve', $assignment))
            ->assertStatus(409);
    }

    public function test_client_information_form_locks_details_from_the_logged_in_account_without_a_roster_match(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create([
            'name' => 'Grace Hopper',
            'id_number' => 'CIF-1003',
            'gender' => 'female',
            'role' => 'student',
        ]);
        $assignment = SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'qf-bo-oss-04-client-information-form',
        ]);

        $response = $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $assignment))
            ->assertOk()
            ->assertSee('Grace')
            ->assertSee('Hopper')
            ->assertSee('CIF-1003')
            ->assertSee($student->email);

        foreach (['last_name', 'first_name', 'student_id', 'email'] as $field) {
            $this->assertMatchesRegularExpression(
                '/<input\b(?=[^>]*\bid="'.$field.'")(?=[^>]*\breadonly\b)[^>]*>/s',
                $response->getContent(),
                "The {$field} field should be read-only when populated from the logged-in account."
            );
        }
    }

    public function test_client_information_form_keeps_unimported_contact_number_editable(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create([
            'name' => 'Grace Hopper',
            'id_number' => 'CIF-1002',
            'gender' => 'female',
            'role' => 'student',
        ]);
        StudentReference::create([
            'id_number' => 'CIF-1002',
            'name' => 'Grace Hopper',
            'gender' => 'female',
            'course' => 'BSIT',
            'year' => '4',
            'source_data' => ['First Name' => 'Grace', 'Last Name' => 'Hopper'],
        ]);
        $assignment = SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'qf-bo-oss-04-client-information-form',
        ]);

        $response = $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $assignment))
            ->assertOk();
        $this->assertMatchesRegularExpression(
            '/<input\b(?=[^>]*\bid="contact_number")(?![^>]*\breadonly\b)[^>]*>/s',
            $response->getContent()
        );

        $details = [];
        foreach (SlipCatalog::all()['qf-bo-oss-04-client-information-form']['groups'] as $group) {
            foreach ($group['fields'] as $field) {
                if ($field['type'] === 'checkboxes') {
                    $details[$field['key']] = $field['required']
                        ? [array_key_first($field['options'])]
                        : [];
                } elseif ($field['required']) {
                    $details[$field['key']] = match ($field['key']) {
                        'contact_number' => '09876543210',
                        'address' => 'Student address',
                        default => 'Student answer',
                    };
                }
            }
        }
        $details['course'] = 'BSIT';
        $details['year_level'] = '4';
        $details['college'] = 'CAT';

        $this->actingAs($student)
            ->post(route('assigned-slips.submit', $assignment), ['details' => $details])
            ->assertSessionHasNoErrors();

        $submission = SlipSubmission::query()->where('user_id', $student->id)->firstOrFail();
        $this->assertSame('09876543210', $submission->data['contact_number']);
    }

    public function test_every_slip_can_be_submitted_and_its_pdf_viewed(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create([
            'id_number' => 'SLIP-1001',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $user = User::factory()->create([
            'id_number' => 'SLIP-STUDENT-1001',
            'gender' => 'female',
            'role' => 'student',
        ]);

        $this->actingAs($teacher)
            ->get(route('slips.index'))
            ->assertRedirect(route('teacher.dashboard'));

        $this->actingAs($user)
            ->get(route('slips.index'))
            ->assertRedirect(route('student.dashboard'));
        $this->actingAs($user)
            ->get('/cns')
            ->assertNotFound();

        foreach (SlipCatalog::all() as $slug => $slip) {
            if ($slug === 'student-referral-slip') {
                continue;
            }

            $relatedAssignmentId = null;
            if ($slug === 'class-admission-slip') {
                $referralSubmission = SlipSubmission::create([
                    'user_id' => $user->id,
                    'slip' => 'student-referral-slip',
                    'data' => [
                        'student_name' => $user->name,
                        'sex' => 'Female',
                        'program_year' => 'BSIT - First Year',
                        'date_absent' => '2026-10-01',
                        'days_absent' => 1,
                        'referral_reasons' => ['class_attendance'],
                    ],
                    'pdf_path' => 'slip-submissions/referral-test.pdf',
                ]);
                $relatedAssignmentId = SlipAssignment::create([
                    'assigned_by' => $teacher->id,
                    'student_id' => $user->id,
                    'slip' => 'student-referral-slip',
                    'status' => 'submitted',
                    'slip_submission_id' => $referralSubmission->id,
                ])->id;
            }

            $assignment = SlipAssignment::create([
                'assigned_by' => $teacher->id,
                'student_id' => $user->id,
                'related_assignment_id' => $relatedAssignmentId,
                'slip' => $slug,
            ]);

            $this->actingAs($user)
                ->get(route('assigned-slips.fillup', $assignment))
                ->assertOk()
                ->assertSee($slip['title']);

            $details = [];

            foreach ($slip['groups'] as $group) {
                foreach ($group['fields'] as $field) {
                    if ($field['type'] === 'checkboxes') {
                        $details[$field['key']] = $field['required']
                            ? [array_key_first($field['options'])]
                            : [];
                    } elseif ($field['required']) {
                        $details[$field['key']] = $field['type'] === 'date'
                            ? '2026-10-07'
                            : ($field['type'] === 'number' ? 1 : 'Sample answer');
                    }
                }
            }
            if ($slug === 'class-admission-slip') {
                $details['student_excuse'] = 'A personal emergency prevented attendance.';
            }
            if ($slug === 'qf-bo-oss-04-client-information-form') {
                $details['course'] = 'BSIT';
                $details['year_level'] = '1';
                $details['college'] = 'CAT';
                $details['contact_number'] = '09123456789';
            }

            $response = $this->actingAs($user)->post(route('assigned-slips.submit', $assignment), [
                'details' => $details,
            ]);
            $response->assertSessionHasNoErrors();

            $submission = SlipSubmission::query()
                ->where('user_id', $user->id)
                ->where('slip', $slug)
                ->latest('id')
                ->firstOrFail();

            $response->assertRedirect(route('slips.submissions.show', $submission));
            $this->assertSame('submitted', $assignment->fresh()->status);
            if ($slug === 'class-admission-slip') {
                $this->assertSame($relatedAssignmentId, $assignment->related_assignment_id);
                $this->assertSame(
                    1,
                    SlipAssignment::query()
                        ->where('related_assignment_id', $relatedAssignmentId)
                        ->where('slip', 'class-admission-slip')
                        ->count()
                );
            }
            Storage::disk('local')->assertExists($submission->pdf_path);
            $storedDocument = Storage::disk('local')->get($submission->pdf_path);
            $this->assertStringStartsWith(
                $slug === 'qf-bo-oss-04-client-information-form' ? "PK\x03\x04" : '%PDF-',
                $storedDocument
            );

            $this->actingAs($user)
                ->get(route('slips.submissions.show', $submission))
                ->assertOk()
                ->assertSee('Completed slip PDF')
                ->assertSee(route('student.dashboard'), false);
            $this->actingAs($user)
                ->get(route('slips.submissions.pdf', $submission))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $historyResponse = $this->actingAs($user)
                ->get(route('slip-history.index'))
                ->assertOk()
                ->assertSee('data-system-theme', false)
                ->assertSee('bg-[#f6f5f1]', false)
                ->assertSee('dark:bg-[#111712]', false)
                ->assertSee('dark:bg-zinc-900', false)
                ->assertSee('dark:text-zinc-100', false)
                ->assertSee('Slip History')
                ->assertDontSee('Referral Tracking')
                ->assertDontSee('Referral ·');
            if ($slug !== 'qf-bo-oss-04-client-information-form') {
                $historyResponse->assertSee(
                    $slug === 'class-admission-slip' ? 'Class Admission Result' : $slip['title']
                );
            }
        }
    }

    public function test_approved_student_forms_offer_downloadable_completed_pdfs(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $slips = [
            ...array_keys(SlipCatalog::studentRequestForms()),
            'class-admission-slip',
        ];

        foreach ($slips as $slip) {
            $submission = SlipSubmission::create([
                'user_id' => $student->id,
                'slip' => $slip,
                'data' => [],
                'pdf_path' => 'slip-submissions/'.$slip.'.pdf',
                'review_status' => 'approved',
                'approved_at' => now(),
            ]);
            SlipAssignment::create([
                'assigned_by' => $student->id,
                'student_id' => $student->id,
                'slip' => $slip,
                'status' => 'approved',
                'slip_submission_id' => $submission->id,
                'completed_at' => now(),
                'approved_at' => now(),
            ]);
        }

        $response = $this->actingAs($student)
            ->get(route('assigned-slips.index'))
            ->assertOk()
            ->assertSee('Download completed PDF');

        foreach ($slips as $slip) {
            $submission = SlipSubmission::query()
                ->where('user_id', $student->id)
                ->where('slip', $slip)
                ->firstOrFail();
            $response->assertSee(route('slips.submissions.pdf', $submission), false);
        }

        $clientInformation = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'qf-bo-oss-04-client-information-form',
            'data' => [],
            'pdf_path' => 'slip-submissions/client-information.pdf',
            'review_status' => 'approved',
            'approved_at' => now(),
        ]);
        $this->actingAs($student)
            ->get(route('slips.submissions.show', $clientInformation))
            ->assertOk()
            ->assertSee(route('slips.submissions.pdf', $clientInformation), false)
            ->assertSee(route('slips.submissions.docx', $clientInformation), false);
    }

    public function test_teacher_referral_sidebar_lists_forms_and_opens_the_selected_preview(): void
    {
        $teacher = User::factory()->create([
            'id_number' => 'TEACHER-1001',
            'gender' => 'female',
            'role' => 'teacher',
        ]);

        $dashboard = $this->actingAs($teacher)
            ->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('data-system-theme', false)
            ->assertSee('bg-[#09ba44]', false)
            ->assertSee('dark:bg-[#20783e]', false)
            ->assertSee('Teacher Dashboard')
            ->assertSee('Create Student Referral')
            ->assertSee('Recent Referrals')
            ->assertSee(route('teacher.referrals-sent'), false)
            ->assertSee(route('slips.fillup', 'student-referral-slip'), false)
            ->assertSee('Student Referral Slip')
            ->assertDontSee('Slip Information')
            ->assertDontSee('Client Information Form')
            ->assertDontSee('Class Admission Slip')
            ->assertDontSee('Student Leave of Absence Slip');

        $this->assertStringStartsWith('/guidance-slips?', route('slips.index', ['preview' => 'student-referral-slip'], false));

        $counselor = User::factory()->create([
            'id_number' => 'COUNSELOR-SLIPS-1',
            'gender' => 'male',
            'role' => 'guidance_counselor',
        ]);
        $this->actingAs($counselor)
            ->get(route('slips.index'))
            ->assertRedirect(route('guidance.dashboard'));
    }

    public function test_only_teachers_can_assign_forms_to_students(): void
    {
        $teacher = User::factory()->create([
            'id_number' => 'FLOW-TEACHER-1',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $student = User::factory()->create([
            'id_number' => 'FLOW-STUDENT-1',
            'gender' => 'female',
            'role' => 'student',
        ]);
        $counselor = User::factory()->create([
            'id_number' => 'FLOW-COUNSELOR-1',
            'gender' => 'male',
            'role' => 'guidance_counselor',
        ]);

        $this->actingAs($student)
            ->post(route('slips.assign', 'student-referral-slip'), ['student_id' => $student->id])
            ->assertForbidden();
        $this->actingAs($counselor)
            ->post(route('slips.assign', 'student-referral-slip'), ['student_id' => $student->id])
            ->assertForbidden();
        $this->actingAs($teacher)
            ->post(route('slips.assign', 'class-admission-slip'), ['student_id' => $student->id])
            ->assertNotFound();

        $this->assertDatabaseCount('slip_assignments', 0);
    }

    public function test_teacher_sends_one_referral_for_each_absence_or_tardy_date(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create([
            'id_number' => 'MULTI-REFERRAL-TEACHER',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $student = User::factory()->create([
            'id_number' => 'MULTI-REFERRAL-STUDENT',
            'gender' => 'male',
            'role' => 'student',
        ]);
        $absenceDates = [
            now()->subDays(2)->toDateString(),
            now()->subDay()->toDateString(),
        ];

        $this->actingAs($teacher)
            ->post(route('slips.assign', 'student-referral-slip'), [
                'student_id' => $student->id,
                'information_verified' => '1',
                'details' => [
                    ...$this->teacherReferralDetails($student),
                    'days_absent' => 2,
                    'absence_dates' => $absenceDates,
                ],
            ])
            ->assertRedirect(route('teacher.dashboard'))
            ->assertSessionHas('status', '2 referrals were sent to Guidance and the student.');

        $referrals = SlipAssignment::query()
            ->with('slipSubmission')
            ->where('assigned_by', $teacher->id)
            ->where('student_id', $student->id)
            ->where('slip', 'student-referral-slip')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $referrals);
        $this->assertSame(
            $absenceDates,
            $referrals->map(fn (SlipAssignment $referral) => $referral->slipSubmission->data['date_absent'])->all()
        );
        $this->assertSame(
            [1, 1],
            $referrals->map(fn (SlipAssignment $referral) => $referral->slipSubmission->data['days_absent'])->all()
        );
        foreach ($referrals as $referral) {
            Storage::disk('local')->assertExists($referral->slipSubmission->pdf_path);
        }
    }

    public function test_guidance_auto_generates_class_admission_receipt_and_requires_one_action_choice(): void
    {
        Notification::fake();
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);
        $referralSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'student-referral-slip',
            'data' => ['received_date' => '2026-11-09'],
            'pdf_path' => 'slip-submissions/received-referral.pdf',
            'review_status' => 'approved',
        ]);
        $referral = SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'student-referral-slip',
            'status' => 'approved',
            'slip_submission_id' => $referralSubmission->id,
            'completed_at' => now(),
        ]);
        $admissionSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'class-admission-slip',
            'data' => ['student_name' => $student->name],
            'pdf_path' => 'slip-submissions/class-admission.pdf',
            'review_status' => 'submitted',
        ]);
        $admission = SlipAssignment::create([
            'assigned_by' => $counselor->id,
            'student_id' => $student->id,
            'related_assignment_id' => $referral->id,
            'slip' => 'class-admission-slip',
            'status' => 'submitted',
            'slip_submission_id' => $admissionSubmission->id,
            'completed_at' => now(),
        ]);

        $this->actingAs($counselor)
            ->get(route('slips.submissions.show', $admissionSubmission))
            ->assertOk()
            ->assertSee('SR-'.now()->format('Y').'-'.sprintf('%06d', $referral->id))
            ->assertSee('2026-11-09')
            ->assertSee('type="radio"', false)
            ->assertDontSee('name="details[referral_slip_number]"', false)
            ->assertDontSee('name="details[date_received]"', false)
            ->assertSee('data-other-action-field', false);

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.approve', $admission), [
                'details' => [
                    'actions_taken' => ['verified_documents', 'life_coaching'],
                    'excused_status' => 'excused',
                ],
            ])
            ->assertSessionHasErrors('details.actions_taken');

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.approve', $admission), [
                'details' => [
                    'actions_taken' => 'other_action',
                    'excused_status' => 'excused',
                ],
            ])
            ->assertSessionHasErrors('details.other_action_detail');

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.approve', $admission), [
                'details' => [
                    'actions_taken' => 'other_action',
                    'other_action_detail' => 'Provided additional counseling',
                    'excused_status' => 'excused',
                ],
            ])
            ->assertRedirect(route('guidance.referrals'));

        $savedData = $admissionSubmission->fresh()->data;
        $this->assertSame(
            'SR-'.now()->format('Y').'-'.sprintf('%06d', $referral->id),
            $savedData['referral_slip_number']
        );
        $this->assertSame('2026-11-09', $savedData['date_received']);
        $this->assertSame('other_action', $savedData['actions_taken']);
        $this->assertSame('Provided additional counseling', $savedData['other_action_detail']);
        $this->assertSame('approved', $admission->fresh()->status);

        $this->actingAs($student)
            ->get(route('slips.submissions.system-preview', $admissionSubmission))
            ->assertOk()
            ->assertSee('Class Admission Slip')
            ->assertSee('Referral Information')
            ->assertSee('Name of Student')
            ->assertSee('Student ID')
            ->assertSee('Cause/s of Absences')
            ->assertSee('Guidance Office Review')
            ->assertSee('Reference Referral Slip No.')
            ->assertSee('Date Received')
            ->assertSee('Action/s Taken')
            ->assertSee('Others')
            ->assertSee('Specify other action')
            ->assertSee('Provided additional counseling')
            ->assertSee('Excused');
    }

    public function test_student_receives_cif_once_and_class_admission_after_a_received_referral(): void
    {
        Notification::fake();
        Storage::fake('local');
        $teacher = User::factory()->create([
            'id_number' => 'FLOW-TEACHER-2',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $counselor = User::factory()->create([
            'id_number' => 'FLOW-COUNSELOR-2',
            'gender' => 'male',
            'role' => 'guidance_counselor',
        ]);
        $student = User::factory()->create([
            'name' => 'First Visit Student',
            'id_number' => 'FLOW-STUDENT-2',
            'gender' => 'female',
            'role' => 'student',
        ]);

        $referral = $this->sendTeacherReferral($teacher, $student);
        $referralDate = $referral->slipSubmission->data['date_absent'];

        $this->actingAs($counselor)
            ->get(route('guidance.dashboard'))
            ->assertOk()
            ->assertSee('data-system-theme', false)
            ->assertSee('bg-[#f6f5f1]', false)
            ->assertSee('dark:bg-[#111712]', false)
            ->assertSee('bg-[#09ba44]', false)
            ->assertSee('dark:bg-[#20783e]', false)
            ->assertSee('Guidance Dashboard')
            ->assertDontSee('Review Submissions')
            ->assertSee('Received Forms')
            ->assertViewHas('activeReferralsCount', 0)
            ->assertSee('Forms awaiting Guidance review')
            ->assertSee($student->name)
            ->assertSee('checks for new Guidance updates every 15 seconds');

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertSee('Received Forms')
            ->assertSee('Referral follow-up')
            ->assertSee('checks for new Guidance updates every 15 seconds')
            ->assertDontSee('Review submissions')
            ->assertDontSee('View filled CIF');

        $response = $this->actingAs($student)
            ->get(route('student.dashboard'));
        $clientInformation = SlipAssignment::query()
            ->where('student_id', $student->id)
            ->where('slip', 'qf-bo-oss-04-client-information-form')
            ->firstOrFail();
        $response->assertRedirect(route('assigned-slips.fillup', $clientInformation));

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('assigned-slips.fillup', $clientInformation));
        $this->assertSame(
            1,
            SlipAssignment::query()
                ->where('student_id', $student->id)
                ->where('slip', 'qf-bo-oss-04-client-information-form')
                ->count()
        );

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.issue', [$referral, 'class-admission-slip']))
            ->assertRedirect(route('guidance.dashboard'));
        Notification::assertNotSentTo($teacher, WorkflowActivity::class);
        Notification::assertSentTo(
            $student,
            WorkflowActivity::class,
            fn (WorkflowActivity $notification): bool => $notification->toDatabase($student)['title'] === 'Class Admission Slip sent to student',
        );
        $classAdmission = SlipAssignment::query()
            ->where('slip', 'class-admission-slip')
            ->firstOrFail();
        $this->assertSame(
            $referral->completed_at->toDateString(),
            $referral->slipSubmission->fresh()->data['effectivity_date']
        );

        $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $classAdmission))
            ->assertOk()
            ->assertSee('Class Admission Details')
            ->assertSee($student->name)
            ->assertSee($referralDate)
            ->assertSee('1')
            ->assertDontSee('name="details[student_name]"', false)
            ->assertDontSee('name="details[date_absent]"', false)
            ->assertDontSee('name="details[days_absent]"', false)
            ->assertDontSee('name="details[referral_slip_number]"', false)
            ->assertDontSee('name="details[date_received]"', false)
            ->assertDontSee('name="details[actions_taken][]"', false)
            ->assertDontSee('name="details[excused_status]"', false);

        $this->actingAs($student)
            ->post(route('assigned-slips.submit', $classAdmission), [
                'details' => [
                    'student_excuse' => 'A personal emergency prevented attendance.',
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'BSIT - First Year',
            $classAdmission->fresh()->slipSubmission->data['program_year']
        );
        $this->assertSame(
            ['class_attendance'],
            $classAdmission->fresh()->slipSubmission->data['absence_causes']
        );
        $this->assertSame('Female', $classAdmission->fresh()->slipSubmission->data['sex']);
        $this->assertSame($referralDate, $classAdmission->fresh()->slipSubmission->data['date_absent']);
        $this->assertSame(1, $classAdmission->fresh()->slipSubmission->data['days_absent']);

        $classAdmissionSubmission = $classAdmission->fresh()->slipSubmission;
        $this->actingAs($counselor)
            ->get(route('slips.submissions.show', $classAdmissionSubmission))
            ->assertOk()
            ->assertSee('Guidance Office Review')
            ->assertSee('Reference Referral Slip No.')
            ->assertSee('Date Received')
            ->assertSee('Action/s Taken')
            ->assertSee('Absence Decision')
            ->assertSee('SR-'.now()->format('Y').'-'.sprintf('%06d', $referral->id))
            ->assertSee('type="radio"', false)
            ->assertDontSee('name="details[referral_slip_number]"', false)
            ->assertDontSee('name="details[date_received]"', false);

        $pdfBeforeGuidanceReview = Storage::disk('local')->get($classAdmissionSubmission->pdf_path);
        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.approve', $classAdmission), [])
            ->assertSessionHasErrors([
                'details.actions_taken',
                'details.excused_status',
            ]);

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.approve', $classAdmission), [
                'details' => [
                    'actions_taken' => 'verified_documents',
                    'excused_status' => 'excused',
                ],
            ])
            ->assertRedirect(route('guidance.referrals'));

        Notification::assertSentTo(
            $teacher,
            WorkflowActivity::class,
            fn (WorkflowActivity $notification): bool => $notification->toDatabase($teacher)['message']
                === "The result of {$student->name}'s referral has been released."
                && $notification->toDatabase($teacher)['title'] === 'Class Admission result released'
                && $notification->toDatabase($teacher)['url'] === route('slips.submissions.show', $classAdmissionSubmission),
        );

        $this->assertSame('approved', $classAdmission->fresh()->status);
        $this->assertSame(
            'SR-'.now()->format('Y').'-'.sprintf('%06d', $referral->id),
            $classAdmissionSubmission->fresh()->data['referral_slip_number']
        );
        $this->assertSame(
            $referral->slipSubmission->fresh()->data['received_date'],
            $classAdmissionSubmission->fresh()->data['date_received']
        );
        $this->assertSame(
            'verified_documents',
            $classAdmissionSubmission->fresh()->data['actions_taken']
        );
        $this->assertSame('excused', $classAdmissionSubmission->fresh()->data['excused_status']);
        $this->assertNotSame(
            $pdfBeforeGuidanceReview,
            Storage::disk('local')->get($classAdmissionSubmission->pdf_path)
        );
    }

    public function test_class_admission_is_held_until_referral_counseling_is_completed(): void
    {
        Storage::fake('local');
        Notification::fake();

        $teacher = User::factory()->create(['role' => 'teacher']);
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $referral = $this->sendTeacherReferral($teacher, $student);
        $appointment = Appointment::create([
            'user_id' => $student->id,
            'referral_id' => $referral->id,
            'scheduled_at' => now()->addDays(2),
            'duration_minutes' => 60,
            'purpose' => 'Counseling for attendance',
            'status' => 'pending_confirmation',
        ]);

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.issue', [$referral, 'class-admission-slip']))
            ->assertStatus(409);
        $this->assertDatabaseMissing('slip_assignments', [
            'related_assignment_id' => $referral->id,
            'slip' => 'class-admission-slip',
        ]);

        $appointment->update(['status' => 'accepted']);
        $this->actingAs($counselor)
            ->post(route('appointments.complete', $appointment), [
                'action_taken' => 'Counseling completed.',
                'concerns' => 'Counseling for attendance',
            ])
            ->assertRedirect(route('appointments.index'));

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.issue', [$referral, 'class-admission-slip']))
            ->assertRedirect(route('guidance.dashboard'));
        $this->assertDatabaseHas('slip_assignments', [
            'related_assignment_id' => $referral->id,
            'slip' => 'class-admission-slip',
        ]);
    }

    public function test_referral_summary_shows_reason_and_count_and_downloads_complete_pdf(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create(['role' => 'teacher']);
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);
        $student = User::factory()->create([
            'name' => 'Referral Modal Student',
            'id_number' => 'REFERRAL-MODAL-1',
            'gender' => 'female',
            'role' => 'student',
        ]);

        $referral = $this->sendTeacherReferral($teacher, $student);
        $submission = $referral->slipSubmission->fresh();
        $this->assertSame('STUDENT-REFERRAL-SLIP', $submission->data['document_code']);
        $this->assertSame('00', $submission->data['revision_number']);
        $this->assertSame($referral->completed_at->toDateString(), $submission->data['effectivity_date']);
        $this->assertSame(
            sprintf('REF-%s-%06d', $referral->completed_at->format('Y'), $referral->id),
            $submission->data['control_number']
        );
        Storage::disk('local')->assertExists($submission->pdf_path);
        $this->actingAs($student)
            ->get(route('slips.submissions.show', $submission))
            ->assertOk()
            ->assertViewHas('referralPdfReady', true);

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('aria-label="View referral details for '.$student->name.'"', false)
            ->assertSee('id="referral-details-modal-'.$referral->id.'"', false)
            ->assertSee('Number of days absent/tardy')
            ->assertSee('Dates absent/tardy')
            ->assertSee(now()->subDay()->toDateString())
            ->assertSee('Class Attendance')
            ->assertSee('Send Class Admission Slip')
            ->assertSee(route('slips.submissions.pdf', $submission), false)
            ->assertDontSee('Document Control Details')
            ->assertDontSee('Preview referral form')
            ->assertDontSee('<iframe', false)
            ->assertDontSee('STUDENT-REFERRAL-SLIP');

        $legacyData = $submission->data->getArrayCopy();
        unset(
            $legacyData['document_code'],
            $legacyData['revision_number'],
            $legacyData['effectivity_date'],
            $legacyData['control_number']
        );
        $submission->update(['data' => $legacyData]);

        $this->actingAs($counselor)
            ->get(route('slips.submissions.pdf', $submission))
            ->assertOk()
            ->assertHeaderContains('content-disposition', 'attachment;');
        $this->assertSame(
            'STUDENT-REFERRAL-SLIP',
            $submission->fresh()->data['document_code']
        );
        Storage::disk('local')->assertExists($submission->pdf_path);

        $this->actingAs($counselor)
            ->post(route('guidance.referrals.document-control', $referral), [
                'details' => [
                    'document_code' => 'CUSTOM-CODE',
                    'revision_number' => '99',
                    'effectivity_date' => '2000-01-01',
                    'control_number' => 'CUSTOM-CONTROL',
                ],
            ])
            ->assertRedirect(route('guidance.referrals'));

        $this->assertSame(
            'STUDENT-REFERRAL-SLIP',
            $submission->fresh()->data['document_code']
        );

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.issue', [$referral, 'class-admission-slip']))
            ->assertRedirect(route('guidance.dashboard'));
        $this->assertSame(
            $referral->completed_at->toDateString(),
            $submission->fresh()->data['effectivity_date']
        );
    }

    public function test_students_can_request_only_their_leave_withdrawal_and_readmission_forms(): void
    {
        $student = User::factory()->create([
            'id_number' => 'FLOW-STUDENT-3',
            'gender' => 'female',
            'role' => 'student',
        ]);
        SlipAssignment::create([
            'assigned_by' => $student->id,
            'student_id' => $student->id,
            'slip' => 'qf-bo-oss-04-client-information-form',
            'status' => 'submitted',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Request a Form from Guidance')
            ->assertSee('Student Leave of Absence Slip')
            ->assertSee('Student Withdrawal / Dropping / Shifting Counseling Slip')
            ->assertSee('Student Readmission Slip')
            ->assertDontSee('Student Referral Slip');

        $response = $this->actingAs($student)
            ->post(route('student.slip-requests.store', 'student-leaveof-absence-slip'));
        $assignment = SlipAssignment::query()
            ->where('student_id', $student->id)
            ->where('slip', 'student-leaveof-absence-slip')
            ->firstOrFail();

        $response->assertRedirect(route('assigned-slips.fillup', $assignment));
        $this->assertSame($student->id, $assignment->assigned_by);
        $this->assertSame($student->id, $assignment->student_id);
        $this->assertSame('pending', $assignment->status);

        $this->actingAs($student)
            ->post(route('student.slip-requests.store', 'class-admission-slip'))
            ->assertNotFound();
        $this->actingAs($student)
            ->post(route('student.slip-requests.store', 'student-leaveof-absence-slip'))
            ->assertStatus(409);
    }

    public function test_students_can_cancel_unsubmitted_requests_without_creating_slip_history(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
        ]);
        $requestableSlugs = array_keys(SlipCatalog::studentRequestForms());

        foreach ($requestableSlugs as $slug) {
            $this->actingAs($student)
                ->post(route('student.slip-requests.store', $slug))
                ->assertRedirect();

            $assignment = SlipAssignment::query()
                ->where('student_id', $student->id)
                ->where('slip', $slug)
                ->firstOrFail();

            $this->actingAs($student)
                ->get(route('assigned-slips.fillup', $assignment))
                ->assertOk()
                ->assertSee('Cancel request')
                ->assertSee(route('assigned-slips.cancel-request', $assignment));

            $this->actingAs($student)
                ->post(route('assigned-slips.cancel-request', $assignment))
                ->assertRedirect(route('student.dashboard'))
                ->assertSessionHas('status', 'Your form request was canceled.');

            $this->assertDatabaseMissing('slip_assignments', ['id' => $assignment->id]);
            $this->assertDatabaseMissing('slip_submissions', [
                'user_id' => $student->id,
                'slip' => $slug,
            ]);
        }

    }

    public function test_student_dashboard_uses_only_database_assignments_and_submissions(): void
    {
        $teacher = User::factory()->create([
            'id_number' => 'DASH-TEACHER-1',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $student = User::factory()->create([
            'id_number' => 'DASH-STUDENT-1',
            'gender' => 'male',
            'role' => 'student',
        ]);
        SlipAssignment::create([
            'assigned_by' => $student->id,
            'student_id' => $student->id,
            'slip' => 'qf-bo-oss-04-client-information-form',
            'status' => 'submitted',
        ]);
        $pending = SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'student-leaveof-absence-slip',
        ]);
        SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'case-referral-slip',
        ]);
        $completedSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'student-referral-slip',
            'data' => [],
            'pdf_path' => 'slip-submissions/dashboard-test.pdf',
        ]);
        SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'student-referral-slip',
            'status' => 'submitted',
            'slip_submission_id' => $completedSubmission->id,
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('data-system-theme', false)
            ->assertSee('bg-[#09ba44]', false)
            ->assertSee('dark:bg-[#20783e]', false)
            ->assertSee('Student Dashboard')
            ->assertSee('Activities')
            ->assertDontSee('Quick Actions')
            ->assertSee('Assigned Slips')
            ->assertSee('Slip History')
            ->assertSee('Request a Form')
            ->assertSee('#request-forms')
            ->assertSee('Pending Assigned Slips')
            ->assertSee('Awaiting Approval')
            ->assertSee('Submitted Slips')
            ->assertDontSee('Appointment Guidance Counseling')
            ->assertDontSee('Recent appointment requests')
            ->assertSee('Student Leave of Absence Slip')
            ->assertDontSee('Case Referral Slip')
            ->assertDontSee('September 15, 2026')
            ->assertDontSee('Academic Concern');
        $response->assertViewHas('pendingAssignmentsCount', 1);
        $response->assertViewHas('awaitingApprovalCount', 1);
        $response->assertViewHas('submittedSlipsCount', 1);

        $this->actingAs($teacher)
            ->get(route('slip-history.index'))
            ->assertForbidden();
    }

    public function test_student_slip_history_lists_referrals_without_referral_tracking(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
        ]);
        $student = User::factory()->create([
            'role' => 'student',
        ]);
        $submission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'student-referral-slip',
            'data' => ['referral_reasons' => ['class_attendance']],
            'pdf_path' => 'slip-submissions/history-referral.pdf',
            'review_status' => 'pending',
        ]);
        SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'student-referral-slip',
            'status' => 'submitted',
            'slip_submission_id' => $submission->id,
        ]);

        $this->actingAs($student)
            ->get(route('slip-history.index'))
            ->assertOk()
            ->assertSee('Teacher Referral')
            ->assertSee('Pending')
            ->assertDontSee('Referral Tracking')
            ->assertDontSee('Referral ·');
    }

    public function test_teacher_verifies_and_sends_a_completed_locked_referral(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create([
            'id_number' => 'TEACHER-2001',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $student = User::factory()->create([
            'name' => 'Selected Student',
            'id_number' => 'STU-2001',
            'gender' => 'male',
            'role' => 'student',
        ]);
        $otherStudent = User::factory()->create([
            'id_number' => 'STU-2002',
            'gender' => 'female',
            'role' => 'student',
        ]);

        $this->actingAs($teacher)
            ->get(route('slips.fillup', 'student-referral-slip'))
            ->assertOk()
            ->assertSee('Verify Student Information')
            ->assertSee('Student ID No.')
            ->assertSee('Name of Student')
            ->assertSee('Date')
            ->assertSee('Sex')
            ->assertSee('Reason for Referral')
            ->assertSee('I verified the selected student')
            ->assertSee('Selected Student')
            ->assertDontSee('<option value="'.$teacher->id.'"', false);

        $this->actingAs($teacher)
            ->post(route('slips.assign', 'student-referral-slip'), [
                'student_id' => $student->id,
                'details' => $this->teacherReferralDetails($student),
            ])
            ->assertSessionHasErrors(['information_verified']);
        $this->assertSame(0, SlipAssignment::count());

        $details = $this->teacherReferralDetails($student);
        $details['student_id'] = 'FORGED-ID';
        $details['student_name'] = 'Incorrect Name';
        $details['sex'] = 'Female';

        $this->actingAs($teacher)
            ->post(route('slips.assign', 'student-referral-slip'), [
                'student_id' => $student->id,
                'information_verified' => '1',
                'details' => $details,
            ])
            ->assertRedirect(route('teacher.dashboard'));

        $assignment = SlipAssignment::firstOrFail();
        $this->assertSame($teacher->id, $assignment->assigned_by);
        $this->assertSame($student->id, $assignment->student_id);
        $this->assertSame('submitted', $assignment->status);
        $submission = $assignment->fresh()->slipSubmission;
        $this->assertNotNull($submission);
        $this->assertSame($student->id, $submission->user_id);
        $this->assertSame($student->id_number, $submission->data['student_id']);
        $this->assertSame($student->name, $submission->data['student_name']);
        $this->assertSame('Male', $submission->data['sex']);
        $this->assertSame(now()->toDateString(), $submission->data['request_date']);
        $this->assertTrue($submission->data['submitted_by_teacher']);
        $this->assertSame('submitted', $submission->review_status);
        $this->assertSame(['class_attendance'], $submission->data['referral_reasons']);
        Storage::disk('local')->assertExists($submission->pdf_path);

        $this->actingAs($student)
            ->get(route('assigned-slips.index'))
            ->assertOk()
            ->assertSee('data-system-theme', false)
            ->assertSee('bg-[#f6f5f1]', false)
            ->assertSee('dark:bg-[#111712]', false)
            ->assertSee('dark:bg-zinc-900', false)
            ->assertSee('Student Referral Slip')
            ->assertSee('View referral sent to Guidance');
        $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $assignment))
            ->assertOk()
            ->assertSee('already sent directly to the Guidance Counselor')
            ->assertDontSee('name="details[referral_reasons][]"', false);
        $this->actingAs($otherStudent)
            ->get(route('assigned-slips.fillup', $assignment))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('assigned-slips.submit', $assignment), [
                'details' => [
                    'student_id' => 'FORGED',
                    'referral_reasons' => ['student_employment'],
                ],
            ])
            ->assertForbidden();
        $this->assertSame(['class_attendance'], $submission->fresh()->data['referral_reasons']);
        $this->assertSame('submitted', $assignment->fresh()->status);

        $counselor = User::factory()->create([
            'id_number' => 'GUIDANCE-2001',
            'gender' => 'female',
            'role' => 'guidance_counselor',
        ]);

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertSee('There are no forms awaiting review');

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('Send Class Admission Slip');

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.approve', $assignment))
            ->assertStatus(409);
        $this->assertSame('submitted', $assignment->fresh()->status);
        $this->assertSame('submitted', $submission->fresh()->review_status);

        $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $assignment))
            ->assertOk()
            ->assertSee('already sent directly to the Guidance Counselor');
    }

    public function test_received_forms_page_unifies_student_requests_and_submitted_forms(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);

        foreach (array_keys(SlipCatalog::studentRequestForms()) as $slip) {
            $this->actingAs($student)
                ->post(route('student.slip-requests.store', $slip))
                ->assertRedirect();
        }

        $referralSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'student-referral-slip',
            'data' => ['submitted_by_teacher' => true],
            'pdf_path' => 'slip-submissions/referral.pdf',
            'review_status' => 'approved',
        ]);
        $referral = SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'student-referral-slip',
            'status' => 'approved',
            'slip_submission_id' => $referralSubmission->id,
            'completed_at' => now(),
        ]);
        $admissionSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'class-admission-slip',
            'data' => [],
            'pdf_path' => 'slip-submissions/class-admission.pdf',
            'review_status' => 'submitted',
        ]);
        SlipAssignment::create([
            'assigned_by' => $counselor->id,
            'student_id' => $student->id,
            'related_assignment_id' => $referral->id,
            'slip' => 'class-admission-slip',
            'status' => 'submitted',
            'slip_submission_id' => $admissionSubmission->id,
            'completed_at' => now(),
        ]);
        $this->actingAs($counselor)
            ->get(route('guidance.slip-review'))
            ->assertRedirect(route('guidance.referrals'));

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertSee('Received Forms')
            ->assertSee('Forms from teachers and students')
            ->assertSee('Student request')
            ->assertSee('Request received')
            ->assertSee($student->name)
            ->assertSee('Student Leave of Absence Slip')
            ->assertSee('Student Readmission Slip')
            ->assertSee('Student Withdrawal / Dropping / Shifting Counseling Slip')
            ->assertSee('Class Admission Slip')
            ->assertSee('Referral follow-up')
            ->assertSee('Teacher: '.$teacher->name)
            ->assertSee('aria-label="View referral details for '.$student->name.'"', false)
            ->assertSee('checks for new Guidance updates every 15 seconds');

        $this->actingAs($counselor)
            ->get(route('guidance.dashboard'))
            ->assertOk()
            ->assertSee('4 items are in the inbox')
            ->assertSee('checks for new Guidance updates every 15 seconds')
            ->assertSee(route('guidance.referrals'));

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee('checks for new Guidance updates every 15 seconds');
    }

    public function test_teacher_submitted_referral_is_received_without_counselor_approval(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create([
            'id_number' => 'EDIT-TEACHER-1',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $student = User::factory()->create([
            'id_number' => 'EDIT-STUDENT-1',
            'gender' => 'male',
            'role' => 'student',
        ]);
        $counselor = User::factory()->create([
            'id_number' => 'EDIT-COUNSELOR-1',
            'gender' => 'female',
            'role' => 'guidance_counselor',
        ]);

        $referral = $this->sendTeacherReferral($teacher, $student);
        $submission = $referral->fresh()->slipSubmission;

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertSee('There are no forms awaiting review');

        $this->actingAs($student)
            ->get(route('assigned-slips.index'))
            ->assertOk()
            ->assertSee('Received by Guidance')
            ->assertSee('View referral sent to Guidance')
            ->assertDontSee('Edit submission');
        $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $referral))
            ->assertOk()
            ->assertSee('already sent directly to the Guidance Counselor')
            ->assertDontSee('name="details[referral_reasons][]"', false);

        $this->actingAs($student)
            ->post(route('assigned-slips.submit', $referral), [
                'details' => [
                    'referral_reasons' => ['psychological_testing'],
                ],
            ])
            ->assertForbidden();
        $this->assertSame(['class_attendance'], $submission->fresh()->data['referral_reasons']);
        $this->assertSame('submitted', $referral->fresh()->status);

        $this->actingAs($counselor)
            ->post(route('guidance.slip-review.approve', $referral))
            ->assertStatus(409);

        $this->assertSame('submitted', $referral->fresh()->status);

        $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $referral))
            ->assertOk()
            ->assertSee('already sent directly to the Guidance Counselor');
    }

    public function test_teacher_can_cancel_own_unapproved_referral_and_linked_forms(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create([
            'id_number' => 'CANCEL-TEACHER-1',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $otherTeacher = User::factory()->create([
            'id_number' => 'CANCEL-TEACHER-2',
            'gender' => 'male',
            'role' => 'teacher',
        ]);
        $student = User::factory()->create([
            'id_number' => 'CANCEL-STUDENT-1',
            'gender' => 'male',
            'role' => 'student',
        ]);
        $counselor = User::factory()->create([
            'id_number' => 'CANCEL-COUNSELOR-1',
            'gender' => 'female',
            'role' => 'guidance_counselor',
        ]);

        $referral = $this->sendTeacherReferral($teacher, $student);
        $referralSubmission = $referral->fresh()->slipSubmission;
        $followupSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'class-admission-slip',
            'data' => ['student_name' => $student->name],
            'pdf_path' => 'slip-submissions/class-admission-test.pdf',
            'review_status' => 'submitted',
        ]);
        $followup = SlipAssignment::create([
            'assigned_by' => $counselor->id,
            'student_id' => $student->id,
            'related_assignment_id' => $referral->id,
            'slip' => 'class-admission-slip',
            'status' => 'submitted',
            'slip_submission_id' => $followupSubmission->id,
        ]);

        $this->actingAs($otherTeacher)
            ->post(route('teacher.referrals.cancel', $referral))
            ->assertNotFound();
        $this->assertSame('submitted', $referral->fresh()->status);

        $this->actingAs($teacher)
            ->get(route('teacher.referrals-sent'))
            ->assertOk()
            ->assertSee('Referral I sent');

        $this->actingAs($teacher)
            ->post(route('teacher.referrals.cancel', $referral))
            ->assertRedirect(route('teacher.dashboard'))
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $referral->fresh()->status);
        $this->assertSame('cancelled', $referralSubmission->fresh()->review_status);
        $this->assertSame('cancelled', $followup->fresh()->status);
        $this->assertSame('cancelled', $followupSubmission->fresh()->review_status);

        $this->actingAs($counselor)
            ->get(route('guidance.referrals'))
            ->assertOk()
            ->assertDontSee($student->name);

        $this->actingAs($student)
            ->get(route('assigned-slips.fillup', $followup))
            ->assertForbidden();
    }

    public function test_teacher_cannot_cancel_approved_referral(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->create([
            'id_number' => 'CANCEL-APPROVED-TEACHER',
            'gender' => 'female',
            'role' => 'teacher',
        ]);
        $student = User::factory()->create([
            'id_number' => 'CANCEL-APPROVED-STUDENT',
            'gender' => 'male',
            'role' => 'student',
        ]);

        $referral = $this->sendTeacherReferral($teacher, $student);
        $referral->update(['status' => 'approved']);

        $this->actingAs($teacher)
            ->post(route('teacher.referrals.cancel', $referral))
            ->assertStatus(409);

        $this->assertSame('approved', $referral->fresh()->status);
    }

    public function test_teacher_students_page_lists_students_and_their_referral_form_pairs_by_date(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create([
            'name' => 'Forms History Student',
            'id_number' => 'FORM-STUDENT-1',
            'role' => 'student',
        ]);
        $referralSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'student-referral-slip',
            'data' => ['student_name' => $student->name],
            'pdf_path' => 'slip-submissions/teacher-referral.pdf',
            'review_status' => 'approved',
        ]);
        $referral = SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'student-referral-slip',
            'status' => 'approved',
            'slip_submission_id' => $referralSubmission->id,
            'completed_at' => now()->subDays(3),
        ]);
        $admissionSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'class-admission-slip',
            'data' => ['student_name' => $student->name],
            'pdf_path' => 'slip-submissions/teacher-admission.pdf',
            'review_status' => 'approved',
        ]);
        SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'related_assignment_id' => $referral->id,
            'slip' => 'class-admission-slip',
            'status' => 'approved',
            'slip_submission_id' => $admissionSubmission->id,
            'completed_at' => now()->subDay(),
        ]);
        $olderReferralSubmission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'student-referral-slip',
            'data' => ['student_name' => $student->name],
            'pdf_path' => 'slip-submissions/older-teacher-referral.pdf',
            'review_status' => 'approved',
        ]);
        SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'student-referral-slip',
            'status' => 'approved',
            'slip_submission_id' => $olderReferralSubmission->id,
            'completed_at' => now()->subDays(10),
        ]);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacherReferral = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'student-referral-slip',
            'data' => ['student_name' => $student->name],
            'pdf_path' => 'slip-submissions/other-teacher-referral.pdf',
            'review_status' => 'approved',
        ]);
        SlipAssignment::create([
            'assigned_by' => $otherTeacher->id,
            'student_id' => $student->id,
            'slip' => 'student-referral-slip',
            'status' => 'approved',
            'slip_submission_id' => $otherTeacherReferral->id,
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($teacher)
            ->get(route('teacher.students'))
            ->assertOk()
            ->assertSee('Students')
            ->assertSee('View Forms')
            ->assertSee('Forms History Student')
            ->assertDontSee('Assign referral');

        preg_match('/data-student-forms="([^"]*)"/', $response->getContent(), $formsMatch);
        $forms = json_decode(
            html_entity_decode($formsMatch[1] ?? '', ENT_QUOTES | ENT_HTML5),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $this->assertCount(2, $forms);
        $this->assertSame(now()->subDays(3)->format('M j, Y'), $forms[0]['date']);
        $this->assertSame(now()->subDays(10)->format('M j, Y'), $forms[1]['date']);
        $this->assertSame('Student Referral', $forms[0]['referral']['title']);
        $this->assertSame('Class Admission', $forms[0]['class_admission']['title']);
        $this->assertSame('Approved', $forms[0]['class_admission']['status']);
        $this->assertNotEmpty($forms[0]['referral']['url']);
        $this->assertNotEmpty($forms[0]['class_admission']['url']);
    }

    public function test_teacher_referral_history_has_a_searchable_student_list(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create([
            'name' => 'History Search Student',
            'id_number' => 'HISTORY-SEARCH-1',
            'role' => 'student',
        ]);
        User::factory()->create([
            'name' => 'Registered Student Without History',
            'id_number' => 'HISTORY-SEARCH-2',
            'role' => 'student',
        ]);
        $referral = SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'slip' => 'student-referral-slip',
            'status' => 'approved',
            'teacher_acknowledged_at' => now(),
            'completed_at' => now(),
        ]);
        SlipAssignment::create([
            'assigned_by' => $teacher->id,
            'student_id' => $student->id,
            'related_assignment_id' => $referral->id,
            'slip' => 'class-admission-slip',
            'status' => 'approved',
            'completed_at' => now(),
        ]);

        $this->actingAs($teacher)
            ->get(route('teacher.referral-history'))
            ->assertOk()
            ->assertSee('Search referral history')
            ->assertSee('data-referral-history-student', false)
            ->assertSee('History Search Student')
            ->assertSee('Registered Student Without History')
            ->assertSee('No acknowledged referrals with a released Class Admission result for this student yet.');
    }

    public function test_teacher_acknowledgement_modal_saves_an_optional_private_note(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $counselor = User::factory()->create(['role' => 'guidance_counselor']);
        $student = User::factory()->create(['role' => 'student']);
        $referrals = collect();

        foreach (range(1, 2) as $number) {
            $referral = SlipAssignment::create([
                'assigned_by' => $teacher->id,
                'student_id' => $student->id,
                'slip' => 'student-referral-slip',
                'status' => 'approved',
            ]);
            SlipAssignment::create([
                'assigned_by' => $counselor->id,
                'student_id' => $student->id,
                'related_assignment_id' => $referral->id,
                'slip' => 'class-admission-slip',
                'status' => 'approved',
                'student_sent_to_teacher_at' => now(),
            ]);
            $referrals->push($referral);
        }

        $this->actingAs($teacher)
            ->get(route('teacher.referrals-sent'))
            ->assertOk()
            ->assertSee('Add a private note/actions taken by you (Optional)')
            ->assertSee('Acknowledge result')
            ->assertSee('name="notes"', false)
            ->assertSee('data-open-acknowledgement', false);

        $this->actingAs($teacher)
            ->post(route('teacher.referrals.acknowledge', $referrals[0]), [
                'notes' => 'Reviewed the result and contacted the student.',
            ])
            ->assertRedirect(route('teacher.referral-history'));
        $this->assertSame(
            'Reviewed the result and contacted the student.',
            $referrals[0]->fresh()->notes,
        );
        $this->assertNotNull($referrals[0]->fresh()->teacher_acknowledged_at);

        $this->actingAs($teacher)
            ->post(route('teacher.referrals.acknowledge', $referrals[1]))
            ->assertRedirect(route('teacher.referral-history'));
        $this->assertNull($referrals[1]->fresh()->notes);
        $this->assertNotNull($referrals[1]->fresh()->teacher_acknowledged_at);
    }

    public function test_class_admission_attachments_open_in_a_modal_with_download_fallback(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        Storage::disk('local')->put('slip-submissions/attachments/evidence.xlsx', 'spreadsheet contents');
        Storage::disk('local')->put('slip-submissions/attachments/evidence.pdf', '%PDF-1.4');
        $submission = SlipSubmission::create([
            'user_id' => $student->id,
            'slip' => 'class-admission-slip',
            'data' => [
                '_attachments' => [
                    [
                        'original_name' => 'KajoRec_Calculation.xlsx',
                        'path' => 'slip-submissions/attachments/evidence.xlsx',
                        'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ],
                    [
                        'original_name' => 'Referral_Summary.pdf',
                        'path' => 'slip-submissions/attachments/evidence.pdf',
                        'mime_type' => 'application/pdf',
                    ],
                ],
            ],
            'pdf_path' => 'slip-submissions/class-admission.pdf',
            'review_status' => 'submitted',
        ]);
        SlipAssignment::create([
            'assigned_by' => $student->id,
            'student_id' => $student->id,
            'slip' => 'class-admission-slip',
            'status' => 'submitted',
            'slip_submission_id' => $submission->id,
        ]);

        $this->actingAs($student)
            ->get(route('slips.submissions.show', $submission))
            ->assertOk()
            ->assertSee('Supporting evidence')
            ->assertSee('Open attachment')
            ->assertSee('Preview is not available for this file type.')
            ->assertSee('download=1')
            ->assertSee('attachment-preview-'.$submission->id.'-1', false)
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($student)
            ->get(route('slips.submissions.attachment', [$submission, 0], absolute: false).'?download=1')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="KajoRec_Calculation.xlsx"');

        $this->actingAs($student)
            ->get(route('slips.submissions.system-preview', $submission))
            ->assertOk()
            ->assertSee('syncPreviewTheme');
    }

    public function test_student_cannot_open_another_students_slip_submission(): void
    {
        $owner = User::factory()->create([
            'id_number' => 'SLIP-1002',
            'gender' => 'female',
            'role' => 'student',
        ]);
        $otherStudent = User::factory()->create([
            'id_number' => 'SLIP-1003',
            'gender' => 'male',
            'role' => 'student',
        ]);
        $submission = SlipSubmission::create([
            'user_id' => $owner->id,
            'slip' => 'student-referral-slip',
            'data' => [],
            'pdf_path' => 'slip-submissions/test.pdf',
        ]);

        $this->actingAs($otherStudent)
            ->get(route('slips.submissions.show', $submission))
            ->assertForbidden();

        $this->actingAs($otherStudent)
            ->get(route('slip-history.index'))
            ->assertOk()
            ->assertDontSee('student-referral-slip');
    }

    /**
     * @return array<string, mixed>
     */
    private function teacherReferralDetails(User $student): array
    {
        $absenceDate = now()->subDay()->toDateString();

        return [
            'student_id' => $student->id_number,
            'student_name' => $student->name,
            'request_date' => now()->toDateString(),
            'program_year' => 'BSIT - First Year',
            'sex' => ucfirst($student->gender),
            'date_absent' => $absenceDate,
            'days_absent' => 1,
            'absence_dates' => [$absenceDate],
            'referral_reasons' => ['class_attendance'],
        ];
    }

    private function sendTeacherReferral(User $teacher, User $student): SlipAssignment
    {
        $this->actingAs($teacher)
            ->post(route('slips.assign', 'student-referral-slip'), [
                'student_id' => $student->id,
                'information_verified' => '1',
                'details' => $this->teacherReferralDetails($student),
            ])
            ->assertRedirect(route('teacher.dashboard'));

        return SlipAssignment::query()
            ->where('slip', 'student-referral-slip')
            ->latest('id')
            ->firstOrFail();
    }
}
