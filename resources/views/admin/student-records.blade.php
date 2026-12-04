<x-layouts::app :title="__('Students Records')">
    <main class="min-h-screen bg-[#f6f5f1] p-5 text-slate-900 dark:bg-[#111712] dark:text-zinc-100 sm:p-6 lg:p-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <header class="flex flex-col gap-4 rounded-2xl bg-white p-6 shadow-sm dark:bg-neutral-900 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <a href="{{ route('guidance.dashboard') }}" class="text-sm font-semibold text-green-700 hover:underline dark:text-green-300">← Guidance dashboard</a>
                    <p class="mt-5 text-sm font-bold uppercase tracking-wide text-green-700 dark:text-green-400">Guidance Office</p>
                    <h1 class="mt-1 text-3xl font-bold">Students Records</h1>
                    <p class="mt-2 text-base text-neutral-600 dark:text-neutral-300">Review approved CIFs, completed slips, and completed appointments for registered students.</p>
                </div>
                <span class="rounded-full bg-green-100 px-4 py-2 text-base font-semibold text-green-800 dark:bg-green-950/50 dark:text-green-200">{{ $students->count() }} students</span>
            </header>

            <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[880px] text-left text-base">
                        <thead class="bg-neutral-100 text-sm font-bold uppercase tracking-wide text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                            <tr>
                                <th class="px-5 py-4 sm:px-7">Student</th>
                                <th class="px-5 py-4">Student ID</th>
                                <th class="px-5 py-4">Account</th>
                                <th class="px-5 py-4">Records</th>
                            </tr>
                        </thead>
                        <tbody id="student-records-list" class="divide-y divide-neutral-200 dark:divide-neutral-800">
                            @forelse ($students as $student)
                                @php
                                    $classAdmissions = $student->slipAssignments->where('slip', 'class-admission-slip');
                                    $pairedAdmissionIds = [];
                                    $slipRecords = $student->slipAssignments
                                        ->where('slip', 'student-referral-slip')
                                        ->sortByDesc('completed_at')
                                        ->map(function ($referral) use ($classAdmissions, &$pairedAdmissionIds) {
                                            $classAdmission = $classAdmissions->first(
                                                fn ($admission) => $admission->related_assignment_id === $referral->id,
                                            );
                                            if ($classAdmission) {
                                                $pairedAdmissionIds[] = $classAdmission->id;
                                            }

                                            $appointment = $referral->appointments->first();
                                            $appointmentLabel = match ($appointment?->status) {
                                                'accepted' => 'Scheduled by counselor',
                                                'done' => 'Appointment completed',
                                                'missed' => 'Appointment missed',
                                                default => 'No appointment scheduled',
                                            };
                                            if ($appointment?->scheduled_at) {
                                                $appointmentLabel .= ' · '.$appointment->scheduled_at->format('M j, Y g:i A');
                                            }

                                            $referralSubmission = $referral->slipSubmission;
                                            $referralData = $referralSubmission?->data?->getArrayCopy() ?? [];
                                            $referralPdfReady = collect(['document_code', 'revision_number', 'effectivity_date', 'control_number'])
                                                ->every(fn ($key) => filled($referralData[$key] ?? null));
                                            $admissionSubmission = $classAdmission?->slipSubmission;

                                            return [
                                                'class_admission' => [
                                                    'title' => $classAdmission ? 'Class Admission Slip' : 'Not issued',
                                                    'url' => $admissionSubmission ? route('slips.submissions.system-preview', $admissionSubmission) : null,
                                                ],
                                                'referral' => [
                                                    'title' => 'Student Referral Slip',
                                                    'url' => $referralSubmission && $referralPdfReady
                                                        ? route('slips.submissions.system-preview', $referralSubmission)
                                                        : null,
                                                ],
                                                'date' => $referral->completed_at?->format('M j, Y g:i A') ?? 'Date not recorded',
                                                'appointment' => $appointmentLabel,
                                                'status' => $classAdmission
                                                    ? 'Referral and class admission completed'
                                                    : 'Referral completed · class admission not issued',
                                                'sort_date' => $referral->completed_at?->timestamp ?? 0,
                                            ];
                                        })
                                        ->concat($classAdmissions
                                            ->reject(fn ($admission) => in_array($admission->id, $pairedAdmissionIds, true))
                                            ->map(fn ($admission) => [
                                                'class_admission' => [
                                                    'title' => 'Class Admission Slip',
                                                    'url' => $admission->slipSubmission
                                                        ? route('slips.submissions.system-preview', $admission->slipSubmission)
                                                        : null,
                                                ],
                                                'referral' => ['title' => '—', 'url' => null],
                                                'date' => $admission->completed_at?->format('M j, Y g:i A') ?? 'Date not recorded',
                                                'appointment' => '—',
                                                'status' => 'Class admission completed',
                                                'sort_date' => $admission->completed_at?->timestamp ?? 0,
                                            ]))
                                        ->sortByDesc('sort_date')
                                        ->values();
                                    $appointments = $student->appointments
                                        ->map(fn ($appointment) => [
                                            'date' => ($appointment->scheduled_at ?? $appointment->completed_at)?->format('M j, Y g:i A') ?? 'Date not recorded',
                                            'completed' => $appointment->completed_at?->format('M j, Y g:i A') ?? 'Date not recorded',
                                            'status' => $appointment->status === 'missed' ? 'Client failed to attend' : 'Done',
                                            'purpose' => $appointment->purpose,
                                            'concerns' => $appointment->concerns,
                                            'action' => $appointment->action_taken,
                                            'duration' => $appointment->duration_minutes ? $appointment->duration_minutes.' minutes' : 'Not recorded',
                                            'counselor' => $appointment->reviewer?->name ?? 'Not recorded',
                                        ])
                                        ->values();
                                    $otherForms = $otherFormAssignments->get($student->id, collect())
                                        ->map(function ($assignment) use ($slips) {
                                            $formTitle = $assignment->slip === 'cns'
                                                ? 'Slip Information'
                                                : ($slips[$assignment->slip]['title'] ?? str($assignment->slip)->replace('-', ' ')->title()->toString());
                                            $formUrl = $assignment->slipSubmission
                                                ? route('slips.submissions.show', $assignment->slipSubmission)
                                                : ($assignment->slipInformation
                                                    ? route('slip-informations.show', $assignment->slipInformation)
                                                    : null);

                                            return [
                                                'title' => $formTitle,
                                                'date' => ($assignment->completed_at ?? $assignment->created_at)?->format('M j, Y g:i A') ?? 'Date not recorded',
                                                'status' => match ($assignment->status) {
                                                    'pending' => 'Request received',
                                                    'submitted' => 'Submitted',
                                                    'approved' => 'Approved',
                                                    default => str($assignment->status)->replace('_', ' ')->title()->toString(),
                                                },
                                                'url' => $formUrl,
                                            ];
                                        })
                                        ->values();
                                @endphp
                                <tr>
                                    <td class="px-5 py-4 font-semibold sm:px-7">{{ $student->name }}</td>
                                    <td class="px-5 py-4 text-neutral-600 dark:text-neutral-300">{{ $student->id_number ?: '—' }}</td>
                                    <td class="px-5 py-4 text-neutral-600 dark:text-neutral-300">{{ $student->is_active && ! $student->is_graduated ? 'Active' : 'Archived' }}</td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap gap-2">
                                            <button type="button" data-cif-modal="student-cif-modal-{{ $student->id }}" class="rounded-lg border border-emerald-300 px-3 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50 dark:border-emerald-800 dark:text-emerald-200 dark:hover:bg-emerald-950/40">CIF</button>
                                            <button type="button" data-appointments="{{ json_encode($appointments->all(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-student-name="{{ $student->name }}" class="rounded-lg border border-sky-300 px-3 py-2 text-sm font-semibold text-sky-800 hover:bg-sky-50 dark:border-sky-800 dark:text-sky-200 dark:hover:bg-sky-950/40">Appointment</button>
                                            <button type="button" data-slip-records="{{ json_encode($slipRecords->all(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-student-name="{{ $student->name }}" class="rounded-lg border border-purple-300 px-3 py-2 text-sm font-semibold text-purple-800 hover:bg-purple-50 dark:border-purple-800 dark:text-purple-200 dark:hover:bg-purple-950/40">Referrals and Class admission</button>
                                            <button type="button" data-other-forms="{{ json_encode($otherForms->all(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-student-name="{{ $student->name }}" class="rounded-lg border border-amber-300 px-3 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-50 dark:border-amber-800 dark:text-amber-200 dark:hover:bg-amber-950/40">Other Forms</button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-12 text-center text-base text-neutral-500">No registered students were found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        @foreach ($students as $student)
            @php
                $cifSubmission = $student->slipSubmissions->first();
                $cifData = $cifSubmission?->data?->getArrayCopy() ?? [];
                $appointments = $student->appointments;
            @endphp
            <dialog id="student-cif-modal-{{ $student->id }}" class="h-[90vh] w-[min(72rem,calc(100%-2rem))] max-w-none rounded-2xl border border-neutral-200 bg-white p-0 text-neutral-900 shadow-2xl backdrop:bg-black/50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
                <div class="flex h-full flex-col">
                    <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-neutral-700">
                        <div>
                            <h2 class="text-lg font-bold">{{ $student->name }} — CIF</h2>
                            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                                Client Information Form · read-only
                                @if ($cifSubmission)
                                    · {{ ucfirst($cifSubmission->review_status) }}
                                @endif
                            </p>
                        </div>
                        <button type="button" onclick="this.closest('dialog').close()" class="text-3xl leading-none text-neutral-400" aria-label="Close CIF">&times;</button>
                    </div>

                    @if (! $cifSubmission)
                        <p class="m-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-base text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100">No filled Client Information Form is available for this student yet.</p>
                    @else
                        <nav class="flex gap-2 border-b border-neutral-200 px-5 py-3 dark:border-neutral-700" aria-label="CIF pages">
                            <button type="button" data-cif-page-target="1" aria-current="page" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white dark:bg-emerald-600">Page 1 · Client Information</button>
                            <button type="button" data-cif-page-target="2" class="rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-600 dark:bg-neutral-800 dark:text-neutral-200 dark:hover:bg-neutral-700">Page 2 · Appointment Records</button>
                        </nav>

                        <section data-cif-page="1" class="min-h-0 flex-1 space-y-5 overflow-y-auto bg-neutral-50 p-5 dark:bg-neutral-950">
                            @foreach ($cifDefinition['groups'] as $group)
                                <section class="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                                    <h3 class="border-b border-neutral-200 pb-3 text-sm font-bold text-neutral-900 dark:border-neutral-700 dark:text-white">{{ $group['title'] }}</h3>
                                    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                                        @foreach ($group['fields'] as $field)
                                            @php($fieldValue = $cifData[$field['key']] ?? null)
                                            <div class="{{ ($field['type'] ?? 'text') === 'textarea' ? 'sm:col-span-2' : '' }}">
                                                <dt class="text-xs font-semibold text-neutral-500 dark:text-neutral-400">{{ $field['label'] }}</dt>
                                                <dd class="mt-1 whitespace-pre-wrap rounded-md bg-neutral-50 px-3 py-2 text-sm text-neutral-900 dark:bg-neutral-800 dark:text-neutral-100">
                                                    @if (($field['type'] ?? 'text') === 'checkboxes')
                                                        @php($selectedOptions = is_array($fieldValue) ? $fieldValue : [])
                                                        @forelse ($field['options'] as $optionValue => $optionLabel)
                                                            @if (in_array($optionValue, $selectedOptions, true))
                                                                <span class="mr-3">{{ $optionLabel }}</span>
                                                            @endif
                                                        @empty
                                                            No response
                                                        @endforelse
                                                        @if ($selectedOptions === [])
                                                            No response
                                                        @endif
                                                    @elseif (($field['type'] ?? 'text') === 'select')
                                                        {{ filled($fieldValue) ? ($field['options'][$fieldValue] ?? $fieldValue) : 'No response' }}
                                                    @else
                                                        {{ filled($fieldValue) ? $fieldValue : 'No response' }}
                                                    @endif
                                                </dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </section>
                            @endforeach
                        </section>

                        <section data-cif-page="2" class="hidden min-h-0 flex-1 overflow-y-auto bg-white p-5 text-neutral-900 dark:bg-neutral-950 dark:text-neutral-100">
                            <div class="overflow-x-auto rounded-xl border border-neutral-200 dark:border-neutral-700">
                                <table class="min-w-full text-left text-sm">
                                    <thead class="bg-neutral-100 text-xs font-bold uppercase tracking-wide text-neutral-700 dark:bg-neutral-800 dark:text-neutral-200">
                                        <tr>
                                            <th class="px-4 py-3">Date</th>
                                            <th class="px-4 py-3">Concerns</th>
                                            <th class="px-4 py-3">Interventions / Actions Taken</th>
                                            <th class="px-4 py-3">Attending Counselor</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                                        @forelse ($appointments as $appointment)
                                            <tr class="align-top text-neutral-800 dark:text-neutral-200">
                                                <td class="whitespace-nowrap px-4 py-3">{{ ($appointment->scheduled_at ?? $appointment->completed_at)?->format('m/d/Y') ?? '—' }}</td>
                                                <td class="min-w-40 px-4 py-3">{{ $appointment->concerns ?? $appointment->purpose ?? '—' }}</td>
                                                <td class="min-w-56 px-4 py-3">{{ $appointment->action_taken ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-4 py-3">{{ $appointment->reviewer?->name ?? '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="px-4 py-8 text-center text-neutral-500 dark:text-neutral-400">No appointment records are available for this student.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif
                </div>
            </dialog>
        @endforeach

        <dialog id="student-record-preview-modal" class="h-[90vh] w-[min(72rem,calc(100%-2rem))] max-w-none rounded-2xl border border-neutral-200 bg-white p-0 text-neutral-900 shadow-2xl backdrop:bg-black/50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-neutral-700">
                    <div>
                        <h2 id="student-record-preview-title" class="text-lg font-bold">Student record</h2>
                        <p id="student-record-preview-note" class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Read-only record preview.</p>
                    </div>
                    <button type="button" onclick="this.closest('dialog').close()" class="text-3xl leading-none text-neutral-400" aria-label="Close record preview">&times;</button>
                </div>
                <iframe id="student-record-preview-frame" title="Read-only student record" class="hidden min-h-0 w-full flex-1 border-0"></iframe>
                <p id="student-record-preview-unavailable" class="hidden m-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-base text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100">The completed record is saved, but its document preview is not available.</p>
            </div>
        </dialog>

        <dialog id="student-appointments-modal" class="h-[85vh] w-[min(72rem,calc(100%-2rem))] max-w-none rounded-2xl border border-sky-200 bg-white p-0 text-neutral-900 shadow-2xl backdrop:bg-black/50 dark:border-sky-900 dark:bg-neutral-900 dark:text-neutral-100">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-neutral-700">
                    <div>
                        <p class="text-sm font-bold uppercase tracking-wide text-sky-700 dark:text-sky-400">Completed appointments</p>
                        <h2 id="student-appointments-title" class="mt-1 text-xl font-bold">Appointments</h2>
                    </div>
                    <button type="button" onclick="this.closest('dialog').close()" class="text-3xl leading-none text-neutral-400" aria-label="Close appointments">&times;</button>
                </div>
                <div class="grid min-h-0 flex-1 grid-cols-1 md:grid-cols-2">
                    <div id="student-appointments-list" class="min-h-0 overflow-y-auto divide-y divide-neutral-100 dark:divide-neutral-800"></div>
                    <section id="student-appointment-detail" class="hidden min-h-0 translate-x-4 overflow-y-auto border-l border-neutral-200 p-5 opacity-0 transition-all duration-300 dark:border-neutral-700 md:p-7" aria-live="polite">
                        <button id="student-appointment-back" type="button" class="mb-4 text-sm font-semibold text-sky-700 hover:underline dark:text-sky-300 md:hidden">← All appointments</button>
                        <h3 id="student-appointment-detail-title" class="text-xl font-bold">Appointment details</h3>
                        <div id="student-appointment-detail-content" class="mt-5 space-y-4 text-base"></div>
                    </section>
                </div>
            </div>
        </dialog>
    </main>

    <script>
        (() => {
            const recordsList = document.getElementById('student-records-list');
            const previewModal = document.getElementById('student-record-preview-modal');
            const previewFrame = document.getElementById('student-record-preview-frame');
            const previewTitle = document.getElementById('student-record-preview-title');
            const previewNote = document.getElementById('student-record-preview-note');
            const previewUnavailable = document.getElementById('student-record-preview-unavailable');
            const appointmentModal = document.getElementById('student-appointments-modal');
            const appointmentList = document.getElementById('student-appointments-list');
            const appointmentDetail = document.getElementById('student-appointment-detail');
            const appointmentDetailTitle = document.getElementById('student-appointment-detail-title');
            const appointmentDetailContent = document.getElementById('student-appointment-detail-content');
            let otherFormsModal = null;

            const appendDocumentLink = (cell, record, studentName) => {
                if (!record.url) {
                    cell.textContent = record.title;
                    return;
                }

                const openRecord = document.createElement('button');
                openRecord.type = 'button';
                openRecord.className = 'font-semibold text-purple-800 underline dark:text-purple-200';
                openRecord.textContent = record.title;
                openRecord.addEventListener('click', () => {
                    previewTitle.textContent = `${studentName} — ${record.title}`;
                    previewNote.textContent = `${record.status || 'Completed'} · ${record.date || ''}`;
                    previewFrame.classList.remove('hidden');
                    previewUnavailable.classList.add('hidden');
                    previewFrame.src = `${record.url}#toolbar=0&navpanes=0&zoom=page-width`;
                    previewModal.showModal();
                });
                cell.append(openRecord);
            };

            document.querySelectorAll('[id^="student-cif-modal-"]').forEach((modal) => {
                const pageButtons = modal.querySelectorAll('[data-cif-page-target]');
                const pages = modal.querySelectorAll('[data-cif-page]');

                pageButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        const selectedPage = button.dataset.cifPageTarget;

                        pageButtons.forEach((pageButton) => {
                            const isSelected = pageButton === button;
                            pageButton.setAttribute('aria-current', isSelected ? 'page' : 'false');
                            pageButton.classList.toggle('bg-emerald-700', isSelected);
                            pageButton.classList.toggle('dark:bg-emerald-600', isSelected);
                            pageButton.classList.toggle('text-white', isSelected);
                            pageButton.classList.toggle('border', !isSelected);
                            pageButton.classList.toggle('border-neutral-300', !isSelected);
                            pageButton.classList.toggle('dark:border-neutral-600', !isSelected);
                            pageButton.classList.toggle('bg-white', !isSelected);
                            pageButton.classList.toggle('dark:bg-neutral-800', !isSelected);
                            pageButton.classList.toggle('text-neutral-700', !isSelected);
                            pageButton.classList.toggle('dark:text-neutral-200', !isSelected);
                            pageButton.classList.toggle('hover:bg-neutral-50', !isSelected);
                            pageButton.classList.toggle('dark:hover:bg-neutral-700', !isSelected);
                        });
                        pages.forEach((page) => {
                            page.classList.toggle('hidden', page.dataset.cifPage !== selectedPage);
                        });
                    });
                });
            });

            recordsList.addEventListener('click', (event) => {
                const cifButton = event.target.closest('[data-cif-modal]');
                if (cifButton) {
                    document.getElementById(cifButton.dataset.cifModal).showModal();
                    return;
                }

                const slipButton = event.target.closest('[data-slip-records]');
                if (slipButton) {
                    const table = document.createElement('table');
                    table.className = 'w-full min-w-[64rem] text-left text-base';
                    table.innerHTML = '<thead class="bg-neutral-100 text-sm font-bold uppercase tracking-wide dark:bg-neutral-800"><tr><th class="px-4 py-3">Class admission</th><th class="px-4 py-3">Referral</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Appointment</th><th class="px-4 py-3">Status</th></tr></thead>';
                    const body = document.createElement('tbody');
                    body.className = 'divide-y divide-neutral-100 dark:divide-neutral-800';

                    const slipRecords = JSON.parse(slipButton.dataset.slipRecords);
                    if (slipRecords.length === 0) {
                        const row = document.createElement('tr');
                        const cell = document.createElement('td');
                        cell.className = 'px-4 py-8 text-center text-neutral-500 dark:text-neutral-400';
                        cell.colSpan = 5;
                        cell.textContent = 'No completed referral or class admission slips are available for this student yet.';
                        row.append(cell);
                        body.append(row);
                    }

                    slipRecords.forEach((record) => {
                        const row = document.createElement('tr');
                        [record.class_admission, record.referral].forEach((formDocument) => {
                            const cell = document.createElement('td');
                            cell.className = 'px-4 py-4 text-neutral-600 dark:text-neutral-300';
                            appendDocumentLink(cell, formDocument, slipButton.dataset.studentName);
                            row.append(cell);
                        });
                        [record.date, record.appointment, record.status].forEach((value) => {
                            const cell = document.createElement('td');
                            cell.className = 'px-4 py-4 text-neutral-600 dark:text-neutral-300';
                            cell.textContent = value;
                            row.append(cell);
                        });
                        body.append(row);
                    });
                    table.append(body);

                    let slipModal = document.getElementById('student-slips-modal');
                    if (!slipModal) {
                        slipModal = document.createElement('dialog');
                        slipModal.id = 'student-slips-modal';
                        slipModal.className = 'max-h-[85vh] w-[min(64rem,calc(100%-2rem))] max-w-none overflow-auto rounded-2xl border border-purple-200 bg-white p-0 shadow-2xl backdrop:bg-black/50 dark:border-purple-900 dark:bg-neutral-900';
                        slipModal.innerHTML = '<div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-neutral-700"><div><p class="text-sm font-bold uppercase tracking-wide text-purple-700 dark:text-purple-400">Completed slips</p><h2 id="student-slips-title" class="mt-1 text-xl font-bold"></h2></div><button type="button" class="text-3xl leading-none text-neutral-400" aria-label="Close slips">&times;</button></div><div class="overflow-x-auto p-4" id="student-slips-table"></div>';
                        slipModal.querySelector('button').addEventListener('click', () => slipModal.close());
                        document.body.append(slipModal);
                    }
                    slipModal.querySelector('#student-slips-title').textContent = `${slipButton.dataset.studentName} — Completed Slips`;
                    slipModal.querySelector('#student-slips-table').replaceChildren(table);
                    slipModal.showModal();
                    return;
                }

                const otherFormsButton = event.target.closest('[data-other-forms]');
                if (otherFormsButton) {
                    if (!otherFormsModal) {
                        otherFormsModal = document.createElement('dialog');
                        otherFormsModal.id = 'student-other-forms-modal';
                        otherFormsModal.className = 'max-h-[85vh] w-[min(64rem,calc(100%-2rem))] max-w-none overflow-auto rounded-2xl border border-amber-200 bg-white p-0 shadow-2xl backdrop:bg-black/50 dark:border-amber-900 dark:bg-neutral-900';
                        otherFormsModal.innerHTML = '<div class="flex items-center justify-between gap-4 border-b border-neutral-200 px-5 py-4 dark:border-neutral-700"><div><p class="text-sm font-bold uppercase tracking-wide text-amber-700 dark:text-amber-400">Student forms</p><h2 id="student-other-forms-title" class="mt-1 text-xl font-bold"></h2></div><button type="button" class="text-3xl leading-none text-neutral-400" aria-label="Close other forms">&times;</button></div><div class="overflow-x-auto p-4" id="student-other-forms-table"></div>';
                        otherFormsModal.querySelector('button').addEventListener('click', () => otherFormsModal.close());
                        document.body.append(otherFormsModal);
                    }

                    const formTable = document.createElement('table');
                    formTable.className = 'w-full min-w-[40rem] text-left text-sm';
                    formTable.innerHTML = '<thead class="bg-neutral-100 text-xs font-bold uppercase tracking-wide dark:bg-neutral-800"><tr><th class="px-4 py-3">Form</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Record</th></tr></thead>';
                    const formBody = document.createElement('tbody');
                    formBody.className = 'divide-y divide-neutral-100 dark:divide-neutral-800';
                    const forms = JSON.parse(otherFormsButton.dataset.otherForms);

                    if (forms.length === 0) {
                        const row = document.createElement('tr');
                        const cell = document.createElement('td');
                        cell.className = 'px-4 py-8 text-center text-neutral-500 dark:text-neutral-400';
                        cell.colSpan = 4;
                        cell.textContent = 'No other forms have been requested or submitted by this student.';
                        row.append(cell);
                        formBody.append(row);
                    }

                    forms.forEach((form) => {
                        const row = document.createElement('tr');
                        [form.title, form.date, form.status].forEach((value) => {
                            const cell = document.createElement('td');
                            cell.className = 'px-4 py-4 text-neutral-600 dark:text-neutral-300';
                            cell.textContent = value;
                            row.append(cell);
                        });

                        const recordCell = document.createElement('td');
                        recordCell.className = 'px-4 py-4';
                        if (form.url) {
                            const link = document.createElement('a');
                            link.href = form.url;
                            link.className = 'font-semibold text-amber-800 underline dark:text-amber-200';
                            link.textContent = 'Open form';
                            recordCell.append(link);
                        } else {
                            recordCell.textContent = '—';
                        }
                        row.append(recordCell);
                        formBody.append(row);
                    });

                    formTable.append(formBody);
                    document.getElementById('student-other-forms-title').textContent = `${otherFormsButton.dataset.studentName} — Other Forms`;
                    document.getElementById('student-other-forms-table').replaceChildren(formTable);
                    otherFormsModal.showModal();
                    return;
                }

                const appointmentsButton = event.target.closest('[data-appointments]');
                if (!appointmentsButton) {
                    return;
                }

                appointmentList.replaceChildren();
                appointmentDetail.classList.add('hidden', 'translate-x-4', 'opacity-0');
                appointmentList.classList.remove('hidden');
                appointmentDetailTitle.textContent = 'Appointment details';
                appointmentDetailContent.replaceChildren();
                document.getElementById('student-appointments-title').textContent = `${appointmentsButton.dataset.studentName} — Appointments`;

                const appointments = JSON.parse(appointmentsButton.dataset.appointments);
                if (appointments.length === 0) {
                    const emptyState = document.createElement('p');
                    emptyState.className = 'p-6 text-center text-base text-neutral-500 dark:text-neutral-400';
                    emptyState.textContent = 'No completed appointments are available for this student yet.';
                    appointmentList.append(emptyState);
                }

                appointments.forEach((appointment) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'w-full px-5 py-4 text-left transition hover:bg-sky-50 dark:hover:bg-sky-950/30';
                    const date = document.createElement('span');
                    date.className = 'block text-base font-semibold';
                    date.textContent = appointment.date;
                    const status = document.createElement('span');
                    status.className = 'mt-1 block text-sm text-neutral-500 dark:text-neutral-400';
                    status.textContent = appointment.status;
                    button.append(date, status);
                    button.addEventListener('click', () => {
                        appointmentDetailTitle.textContent = appointment.status;
                        appointmentDetailContent.replaceChildren();
                        [
                            ['Scheduled', appointment.date],
                            ['Completed', appointment.completed],
                            ['Purpose', appointment.purpose],
                            ['Concerns', appointment.concerns],
                            ['Interventions / actions taken', appointment.action],
                            ['Duration', appointment.duration],
                            ['Attending counselor', appointment.counselor],
                        ].forEach(([label, value]) => {
                            const item = document.createElement('div');
                            const itemLabel = document.createElement('p');
                            itemLabel.className = 'text-sm font-semibold text-neutral-500 dark:text-neutral-400';
                            itemLabel.textContent = label;
                            const itemValue = document.createElement('p');
                            itemValue.className = 'mt-1 whitespace-pre-wrap text-base';
                            itemValue.textContent = value || '—';
                            item.append(itemLabel, itemValue);
                            appointmentDetailContent.append(item);
                        });
                        appointmentList.classList.add('hidden', 'md:block');
                        appointmentDetail.classList.remove('hidden');
                        window.requestAnimationFrame(() => appointmentDetail.classList.remove('translate-x-4', 'opacity-0'));
                    });
                    appointmentList.append(button);
                });
                appointmentModal.showModal();
            });

            document.getElementById('student-appointment-back').addEventListener('click', () => {
                appointmentList.classList.remove('hidden');
                appointmentDetail.classList.add('hidden', 'translate-x-4', 'opacity-0');
            });
            previewModal.addEventListener('close', () => {
                previewFrame.src = '';
            });
        })();
    </script>
</x-layouts::app>
