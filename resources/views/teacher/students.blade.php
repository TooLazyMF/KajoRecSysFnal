<x-layouts::app :title="__('Students')">
    <main class="min-h-screen bg-[#f6f5f1] p-5 text-gray-900 dark:bg-[#111712] dark:text-zinc-100 sm:p-6 lg:p-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <header>
                <h1 class="text-2xl font-bold">Students</h1>
                <p class="mt-1 text-base text-gray-500 dark:text-zinc-400">View the referral and Class Admission forms you have submitted for each student.</p>
            </header>

            <section class="space-y-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                <label class="block">
                    <span class="mb-2 block text-base font-semibold">Search students</span>
                    <input id="student_search" type="search" autocomplete="off" placeholder="Search by name, ID, or email" class="w-full rounded-lg border-zinc-300 bg-white px-4 py-3 text-base text-zinc-900 shadow-sm focus:border-green-700 focus:ring-green-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
                </label>
                <p class="text-sm text-gray-500 dark:text-zinc-400"><span id="student_count">{{ $students->count() }}</span> registered {{ str()->plural('student', $students->count()) }}</p>

                <div class="overflow-x-auto rounded-xl border border-neutral-200 dark:border-zinc-700">
                    <table class="w-full min-w-[48rem] text-left text-sm">
                        <thead class="bg-neutral-100 text-xs font-bold uppercase tracking-wide text-neutral-600 dark:bg-zinc-800 dark:text-zinc-300">
                            <tr>
                                <th class="px-5 py-4">Student</th>
                                <th class="px-5 py-4">Student ID</th>
                                <th class="px-5 py-4">Account</th>
                                <th class="px-5 py-4">Records</th>
                            </tr>
                        </thead>
                        <tbody id="student-records-list" class="divide-y divide-neutral-200 dark:divide-zinc-800">
                            @forelse ($students as $student)
                                @php
                                    $studentForms = $referralsByStudent->get($student->id, collect())
                                        ->map(function ($referral) {
                                            $admission = $referral->followups->firstWhere('related_assignment_id', $referral->id);
                                            $referralSubmission = $referral->slipSubmission;
                                            $admissionSubmission = $admission?->slipSubmission;
                                            $recordDate = $referral->completed_at ?? $referral->created_at;

                                            return [
                                                'date' => $recordDate?->format('M j, Y') ?? 'Date not recorded',
                                                'sort_date' => $recordDate?->timestamp ?? 0,
                                                'referral' => [
                                                    'title' => 'Student Referral',
                                                    'status' => match ($referral->status) {
                                                        'pending' => 'Awaiting student',
                                                        'submitted' => 'Received by Guidance',
                                                        'approved' => 'Approved',
                                                        default => str($referral->status)->replace('_', ' ')->title()->toString(),
                                                    },
                                                    'url' => $referralSubmission
                                                        ? route('slips.submissions.system-preview', $referralSubmission)
                                                        : null,
                                                ],
                                                'class_admission' => [
                                                    'title' => 'Class Admission',
                                                    'status' => match ($admission?->status) {
                                                        'pending' => 'Awaiting student',
                                                        'submitted' => 'Submitted',
                                                        'approved' => 'Approved',
                                                        null => 'Not issued',
                                                        default => str($admission->status)->replace('_', ' ')->title()->toString(),
                                                    },
                                                    'url' => $admissionSubmission
                                                        ? route('slips.submissions.system-preview', $admissionSubmission)
                                                        : null,
                                                ],
                                            ];
                                        })
                                        ->sortByDesc('sort_date')
                                        ->values();
                                @endphp
                                <tr data-student-row data-search="{{ strtolower($student->name.' '.$student->id_number.' '.$student->email) }}">
                                    <td class="px-5 py-4 font-semibold">{{ $student->name }}</td>
                                    <td class="px-5 py-4 text-neutral-600 dark:text-zinc-300">{{ $student->id_number ?: '—' }}</td>
                                    <td class="px-5 py-4">
                                        @if ($student->is_active && ! $student->is_graduated)
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Active</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-neutral-100 px-2.5 py-1 text-xs font-semibold text-neutral-700 dark:bg-zinc-800 dark:text-zinc-300">Archived</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <button type="button" data-student-forms="{{ json_encode($studentForms->all(), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}" data-student-name="{{ $student->name }}" class="rounded-lg border border-emerald-300 px-3 py-2 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-600 dark:border-emerald-800 dark:text-emerald-200 dark:hover:bg-emerald-950/40">View Forms</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-10 text-center text-neutral-500 dark:text-zinc-400">No student accounts are registered yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p id="no_student_matches" class="hidden rounded-lg bg-zinc-50 p-5 text-center text-base text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">No students match your search.</p>
            </section>
        </div>

        <dialog id="teacher-student-forms-modal" class="max-h-[85vh] w-[min(72rem,calc(100%-2rem))] max-w-none overflow-auto rounded-2xl border border-emerald-200 bg-white p-0 text-zinc-900 shadow-2xl backdrop:bg-black/60 dark:border-emerald-900 dark:bg-zinc-900 dark:text-zinc-100" aria-labelledby="teacher-student-forms-title">
            <header class="flex items-center justify-between gap-4 border-b border-zinc-200 p-5 dark:border-zinc-700">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Student records</p>
                    <h2 id="teacher-student-forms-title" class="mt-1 text-xl font-bold"></h2>
                </div>
                <button type="button" data-close-student-forms class="rounded-lg px-3 py-1 text-2xl text-zinc-500 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800" aria-label="Close student forms">&times;</button>
            </header>
            <div class="overflow-x-auto p-4 sm:p-5">
                <table class="w-full min-w-[52rem] text-left text-sm">
                    <thead class="bg-neutral-100 text-xs font-bold uppercase tracking-wide text-neutral-600 dark:bg-zinc-800 dark:text-zinc-300">
                        <tr>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Referral</th>
                            <th class="px-4 py-3">Class Admission</th>
                        </tr>
                    </thead>
                    <tbody id="teacher-student-forms-list" class="divide-y divide-neutral-200 dark:divide-zinc-700"></tbody>
                </table>
            </div>
        </dialog>

        <dialog id="teacher-form-preview-modal" class="h-[90vh] w-[min(72rem,calc(100%-2rem))] max-w-none rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 shadow-2xl backdrop:bg-black/60 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
            <header class="flex items-center justify-between gap-4 border-b border-zinc-200 p-4 dark:border-zinc-700">
                <h2 id="teacher-form-preview-title" class="text-lg font-bold"></h2>
                <button type="button" data-close-form-preview class="rounded-lg px-3 py-1 text-2xl text-zinc-500 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800" aria-label="Close form preview">&times;</button>
            </header>
            <iframe id="teacher-form-preview-frame" title="Student form preview" class="h-[calc(90vh-4rem)] w-full border-0"></iframe>
        </dialog>
    </main>
    <script>
        (() => {
            const search = document.getElementById('student_search');
            const rows = Array.from(document.querySelectorAll('[data-student-row]'));
            const count = document.getElementById('student_count');
            const noMatches = document.getElementById('no_student_matches');
            const formsModal = document.getElementById('teacher-student-forms-modal');
            const formsList = document.getElementById('teacher-student-forms-list');
            const previewModal = document.getElementById('teacher-form-preview-modal');
            const previewFrame = document.getElementById('teacher-form-preview-frame');

            search.addEventListener('input', () => {
                const query = search.value.trim().toLocaleLowerCase();
                let visibleCount = 0;
                rows.forEach((row) => {
                    row.hidden = !row.dataset.search.includes(query);
                    if (!row.hidden) visibleCount += 1;
                });
                count.textContent = visibleCount;
                noMatches.classList.toggle('hidden', visibleCount > 0);
            });

            document.getElementById('student-records-list').addEventListener('click', (event) => {
                const button = event.target.closest('[data-student-forms]');
                if (!button) return;

                formsList.replaceChildren();
                document.getElementById('teacher-student-forms-title').textContent = `${button.dataset.studentName} — Forms`;
                const records = JSON.parse(button.dataset.studentForms);
                if (records.length === 0) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 3;
                    cell.className = 'px-4 py-8 text-center text-zinc-500 dark:text-zinc-400';
                    cell.textContent = 'You have not sent any referrals for this student yet.';
                    row.append(cell);
                    formsList.append(row);
                }

                records.forEach((record) => {
                    const row = document.createElement('tr');
                    const date = document.createElement('td');
                    date.className = 'whitespace-nowrap px-4 py-4 font-medium';
                    date.textContent = record.date;
                    row.append(date);

                    [record.referral, record.class_admission].forEach((form) => {
                        const cell = document.createElement('td');
                        cell.className = 'px-4 py-4';
                        const status = document.createElement('span');
                        status.className = 'mb-2 block text-xs text-zinc-500 dark:text-zinc-400';
                        status.textContent = form.status;
                        cell.append(status);
                        if (form.url) {
                            const preview = document.createElement('button');
                            preview.type = 'button';
                            preview.className = 'font-semibold text-emerald-700 underline hover:text-emerald-900 dark:text-emerald-300 dark:hover:text-emerald-200';
                            preview.textContent = `View ${form.title}`;
                            preview.addEventListener('click', () => {
                                document.getElementById('teacher-form-preview-title').textContent = `${button.dataset.studentName} — ${form.title}`;
                                previewFrame.src = form.url;
                                previewModal.showModal();
                            });
                            cell.append(preview);
                        } else {
                            const unavailable = document.createElement('span');
                            unavailable.className = 'text-zinc-500 dark:text-zinc-400';
                            unavailable.textContent = form.status;
                            cell.append(unavailable);
                        }
                        row.append(cell);
                    });
                    formsList.append(row);
                });

                formsModal.showModal();
            });

            document.querySelector('[data-close-student-forms]').addEventListener('click', () => formsModal.close());
            document.querySelector('[data-close-form-preview]').addEventListener('click', () => previewModal.close());
            formsModal.addEventListener('click', (event) => {
                if (event.target === formsModal) formsModal.close();
            });
            previewModal.addEventListener('click', (event) => {
                if (event.target === previewModal) previewModal.close();
            });
            previewModal.addEventListener('close', () => { previewFrame.src = 'about:blank'; });
        })();
    </script>
</x-layouts::app>
