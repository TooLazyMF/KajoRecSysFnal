<x-layouts::app :title="__('Manage Users')">
    <main class="min-h-screen bg-[#f6f5f1] p-5 text-slate-900 dark:bg-[#111712] dark:text-zinc-100 sm:p-6 lg:p-8">
        <div class="mx-auto flex w-full max-w-7xl flex-col gap-6">
            <header>
                <h1 class="text-3xl font-bold">Manage Users</h1>
                <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-400">
                    Review account requests, manage teacher and student accounts, and mark students as graduates.
                </p>
            </header>

            @if (session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <section class="order-2 space-y-5 rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-700 dark:bg-neutral-900 sm:p-6">
                <div>
                    <h2 class="text-xl font-bold">Student Accounts</h2>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Students arranged by college, course, and year level from their CIF.</p>
                </div>
                <label class="block">
                    <span class="mb-2 block text-base font-semibold">Search students</span>
                    <input id="manage_student_search" type="search" autocomplete="off" placeholder="Search by name, ID, college, or course" class="w-full rounded-lg border-neutral-300 bg-white px-4 py-3 text-base shadow-sm focus:border-green-700 focus:ring-green-700 dark:border-neutral-600 dark:bg-neutral-800 dark:text-white">
                </label>
                <p class="text-sm text-neutral-500 dark:text-neutral-400"><span id="manage_student_count">{{ $students->count() }}</span> registered {{ str()->plural('student', $students->count()) }}</p>
                <div id="manage_student_groups" class="space-y-3">
                    @forelse ($students->groupBy(fn ($student) => \App\Support\SlipCatalog::canonicalCollege($studentCifs->get($student->id)['college'] ?? null) ?: 'College not listed')->sortKeys() as $college => $collegeStudents)
                            <details class="manage-college-group group overflow-hidden rounded-xl border border-emerald-200 dark:border-emerald-800" data-college-group>
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 bg-neutral-50 px-5 py-4 hover:bg-emerald-50 dark:bg-neutral-800 dark:hover:bg-neutral-700">
                                    <span><span class="block text-base font-semibold">{{ \App\Support\SlipCatalog::collegeOptions()[$college] ?? $college }}</span><span class="text-sm text-neutral-500 dark:text-neutral-400"><span data-group-count>{{ $collegeStudents->count() }}</span> {{ str()->plural('student', $collegeStudents->count()) }}</span></span><span class="transition group-open:rotate-180" aria-hidden="true">⌄</span>
                                </summary>
                                <div class="space-y-5 border-t border-neutral-200 p-4 dark:border-neutral-700">
                                @foreach ($collegeStudents->groupBy(fn ($student) => $studentCifs->get($student->id)['course'] ?? $studentReferences->get(\App\Models\StudentReference::normalizeIdNumber($student->id_number))?->course ?: 'Course not listed')->sortKeys() as $course => $courseStudents)
                                    <h3 class="mb-3 text-base font-bold text-emerald-800 dark:text-emerald-300">{{ $course }}</h3>
                                @foreach ($courseStudents->groupBy(fn ($student) => $studentCifs->get($student->id)['year_level'] ?? $studentReferences->get(\App\Models\StudentReference::normalizeIdNumber($student->id_number))?->year ?: 'Year level not listed')->sortKeys() as $yearLevel => $yearStudents)
                                    <section data-year-group>
                                        <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-neutral-600 dark:text-neutral-300">{{ $yearLevel }}</h3>
                                        <div class="grid gap-3 md:grid-cols-2">
                                            @foreach ($yearStudents as $user)
                                                @php($reference = $studentReferences->get(\App\Models\StudentReference::normalizeIdNumber($user->id_number)))
                                                @php($cif = $studentCifs->get($user->id, []))
                                                <article class="manage-student-card rounded-lg border border-neutral-200 p-4 dark:border-neutral-700" data-search="{{ strtolower($user->name.' '.$user->id_number.' '.$user->email.' '.$college.' '.$course.' '.($cif['year_level'] ?? $reference?->year)) }}">
                                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                                        <h4 class="text-xl font-bold">{{ $user->name }}</h4>
                                                        <div class="flex flex-wrap gap-2">
                                                            <form id="user-status-form-{{ $user->id }}" method="POST" action="{{ route('admin.users.status', $user) }}">
                                                                @csrf<input type="hidden" name="action" value="{{ $user->is_active ? 'deactivate' : 'activate' }}">
                                                                @if ($user->is_active)
                                                                    <button type="button" data-deactivate-trigger data-form-id="user-status-form-{{ $user->id }}" data-user-name="{{ $user->name }}" class="rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-100 dark:border-red-800 dark:bg-red-950/40 dark:text-red-300">Deactivate</button>
                                                                @else
                                                                    <button type="submit" class="rounded-lg border border-neutral-300 px-3 py-2 text-xs font-semibold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:text-neutral-200 dark:hover:bg-neutral-800">Activate</button>
                                                                @endif
                                                            </form>
                                                            @if (! $user->is_graduated)
                                                                <form method="POST" action="{{ route('admin.users.status', $user) }}">@csrf<input type="hidden" name="action" value="graduate"><button type="submit" class="rounded-lg bg-[#09ba44] px-3 py-2 text-xs font-semibold text-[#092010] hover:bg-[#079b38] dark:bg-[#20783e] dark:text-white">Mark as graduate</button></form>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="mt-3 flex flex-wrap gap-2 text-sm">
                                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-gray-200 text-gray-700 dark:bg-zinc-700 dark:text-zinc-300' }}">{{ $user->is_active ? 'Active' : 'Deactivated' }}</span>
                                                        @if ($user->is_graduated)<span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Graduated</span>@endif
                                                    </div>
                                                    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm text-neutral-600 dark:text-neutral-300">
                                                        <div class="flex flex-wrap gap-x-1"><dt class="font-semibold">Student ID:</dt><dd>{{ $user->id_number ?: 'Not provided' }}</dd></div>
                                                        <div class="flex flex-wrap gap-x-1"><dt class="font-semibold">Year Lvl:</dt><dd>{{ $cif['year_level'] ?? $reference?->year ?: 'Not listed' }}</dd></div>
                                                        <div class="flex flex-wrap gap-x-1"><dt class="font-semibold">Gender:</dt><dd>{{ $user->gender ? ucfirst($user->gender) : 'Not provided' }}</dd></div>
                                                        <div class="flex flex-wrap gap-x-1"><dt class="font-semibold">Email:</dt><dd class="break-all">{{ $user->email }}</dd></div>
                                                    </dl>
                                                </article>
                                            @endforeach
                                        </div>
                                    </section>
                                @endforeach
                                @endforeach
                                </div>
                            </details>
                    @empty
                        <p class="rounded-lg bg-neutral-50 p-5 text-center text-neutral-500 dark:bg-neutral-800">No student accounts are registered.</p>
                    @endforelse
                </div>
                <p id="manage_no_student_matches" class="hidden rounded-lg bg-neutral-50 p-5 text-center text-neutral-500 dark:bg-neutral-800">No students match your search.</p>
            </section>

            <section class="order-1 overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                <div class="p-5 sm:p-6">
                    <h2 class="text-xl font-bold">Account requests</h2>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Review each school ID photo, then approve the account as a student or teacher. Approved users must verify their email before accessing the app. Photos are deleted after a decision.</p>
                </div>
                <div class="space-y-4 px-5 pb-5 sm:px-6 sm:pb-6">
                    @forelse ($teacherRequests as $teacherRequest)
                        <article id="teacher-account-request-{{ $teacherRequest->id }}" class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-700">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <h3 class="font-semibold">{{ $teacherRequest->name }}</h3>
                                    <p class="text-sm text-neutral-600 dark:text-neutral-400">{{ $teacherRequest->email }}</p>
                                    <p class="text-sm text-neutral-600 dark:text-neutral-400">School ID: {{ $teacherRequest->id_number }}</p>
                                    <p class="mt-1 text-xs text-neutral-500">Submitted {{ $teacherRequest->created_at?->format('M j, Y g:i A') }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($teacherRequest->status === \App\Models\TeacherAccountRequest::PENDING && ($teacherRequest->id_photo_contents || $teacherRequest->id_photo_path))
                                        <a href="{{ route('admin.teacher-requests.photo', $teacherRequest) }}" target="_blank" rel="noopener" data-teacher-photo-preview data-photo-alt="ID photo submitted by {{ $teacherRequest->name }}" aria-haspopup="dialog" aria-controls="teacher-photo-preview" class="self-start rounded-lg border border-blue-300 px-3 py-2 text-sm font-semibold text-blue-700 dark:border-blue-700 dark:text-blue-300">View ID photo</a>
                                    @endif
                                    <span class="self-start rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900 dark:bg-amber-900/40 dark:text-amber-200">Waiting for your approval</span>
                                </div>
                            </div>
                            <div class="mt-4 flex flex-col gap-3 border-t border-neutral-200 pt-4 dark:border-neutral-700 sm:flex-row sm:items-end">
                                <form method="POST" action="{{ route('admin.teacher-requests.approve', $teacherRequest) }}" class="flex flex-wrap gap-2">
                                    @csrf
                                    <input type="hidden" name="account_role" data-account-role-input>
                                    <input type="hidden" name="counselor_password" data-counselor-password-input>
                                    <button type="button" data-counselor-auth-trigger data-auth-action="approve" data-auth-form="approve" data-account-role="student" class="rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">Approve as student</button>
                                    <button type="button" data-counselor-auth-trigger data-auth-action="approve" data-auth-form="approve" data-account-role="teacher" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Approve as teacher</button>
                                </form>
                                <form method="POST" action="{{ route('admin.teacher-requests.decline', $teacherRequest) }}" class="flex flex-1 flex-col gap-2 sm:flex-row sm:items-end">
                                    @csrf
                                    <input type="hidden" name="counselor_password" data-counselor-password-input>
                                    <label class="flex-1 text-sm font-medium">
                                        Optional note for the applicant
                                        <input name="decision_message" type="text" maxlength="1000" class="mt-1 w-full rounded-lg border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-800">
                                    </label>
                                    <button type="button" data-counselor-auth-trigger data-auth-action="decline" data-auth-form="decline" class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 dark:border-red-700 dark:text-red-300">Decline</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-lg bg-neutral-50 p-5 text-center text-neutral-500 dark:bg-neutral-800">There are no account requests waiting for review.</p>
                    @endforelse
                </div>
            </section>

            <section class="order-3 overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                <h2 class="px-6 pt-6 text-xl font-bold">Teacher Accounts</h2>
                <div class="overflow-x-auto p-4 sm:p-6">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-neutral-50 dark:bg-neutral-800"><tr><th class="px-6 py-3 font-medium text-neutral-500">Teacher</th><th class="px-6 py-3 font-medium text-neutral-500">Account</th><th class="px-6 py-3 font-medium text-neutral-500">Actions</th></tr></thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse ($teachers as $user)
                                <tr>
                                    <td class="px-6 py-4"><p class="font-medium">{{ $user->name }}</p><p class="text-xs text-neutral-500">{{ $user->email ?: 'Email not provided' }}</p></td>
                                    <td class="px-6 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->hasVerifiedEmail() && $user->is_active ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300' }}">{{ ! $user->hasVerifiedEmail() ? 'Awaiting Gmail verification' : ($user->is_active ? 'Active' : 'Deactivated') }}</span></td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($user->has_approved_account_request)
                                                <span class="text-xs text-neutral-500">Locked: account-request details</span>
                                            @elseif ($user->has_logged_in)
                                                <span class="text-xs text-neutral-500">Locked after first login</span>
                                            @else
                                                <a href="{{ route('admin.teachers.edit', $user) }}" class="rounded-lg border border-green-300 px-3 py-2 text-xs font-semibold text-green-700 hover:bg-green-50 dark:border-green-700 dark:text-green-300">Edit</a>
                                            @endif
                                            <form id="user-status-form-{{ $user->id }}" method="POST" action="{{ route('admin.users.status', $user) }}">@csrf<input type="hidden" name="action" value="{{ $user->is_active ? 'deactivate' : 'activate' }}">@if ($user->is_active)<button type="button" data-deactivate-trigger data-form-id="user-status-form-{{ $user->id }}" data-user-name="{{ $user->name }}" class="rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-100">Deactivate</button>@else<button type="submit" class="rounded-lg border border-neutral-300 px-3 py-2 text-xs font-semibold">Activate</button>@endif</form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-6 py-8 text-center text-neutral-500">No teacher accounts are registered.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($teachers->hasPages())<div class="border-t border-neutral-200 px-6 py-4 dark:border-neutral-700">{{ $teachers->links() }}</div>@endif
            </section>
        </div>
    </main>

    <dialog
        id="teacher-photo-preview"
        class="fixed inset-0 m-auto h-fit max-h-[calc(100dvh-2rem)] w-[min(94vw,80rem)] max-w-none overflow-hidden rounded-xl border border-neutral-700 bg-neutral-950 p-2 text-white shadow-2xl backdrop:bg-black/80"
        aria-label="Teacher ID photo preview"
    >
        <button
            type="button"
            data-close-teacher-photo-preview
            aria-label="Close photo preview"
            class="absolute right-4 top-4 z-10 grid size-10 place-items-center rounded-full bg-black/70 text-2xl text-white shadow hover:bg-black focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
        >
            <span aria-hidden="true">&times;</span>
        </button>
        <img
            data-teacher-photo-image
            alt="Teacher ID photo preview"
            class="mx-auto max-h-[calc(100dvh-4rem)] max-w-full object-contain"
            hidden
        >
        <p
            data-teacher-photo-error
            class="absolute inset-x-4 bottom-4 rounded-lg bg-black/80 px-4 py-3 text-center text-sm text-white"
            role="alert"
            hidden
        >
            This photo is no longer available. Ask the teacher to submit a new request.
        </p>
    </dialog>

    <dialog id="counselor-password-modal" class="w-[min(32rem,calc(100%-2rem))] rounded-2xl border border-green-200 bg-white p-0 text-neutral-900 shadow-2xl backdrop:bg-black/50 dark:border-green-900 dark:bg-zinc-900 dark:text-zinc-100" aria-labelledby="counselor-password-modal-title">
        <form method="dialog" id="counselor-password-dialog-form" class="p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-green-700 dark:text-green-400">Security confirmation</p>
                    <h2 id="counselor-password-modal-title" class="mt-1 text-xl font-bold">Confirm counselor identity</h2>
                </div>
                <button type="button" data-counselor-auth-cancel class="text-2xl leading-none text-neutral-400 hover:text-neutral-700 dark:hover:text-zinc-100" aria-label="Close counselor password notice">&times;</button>
            </div>
            <p id="counselor-password-modal-message" class="mt-4 text-sm leading-6 text-neutral-700 dark:text-zinc-300"></p>
            <label class="mt-5 block text-sm font-medium">
                Counselor account password
                <input id="counselor-password-modal-input" type="password" autocomplete="current-password" required class="mt-1 w-full rounded-lg border-neutral-300 bg-white px-3 py-2 dark:border-neutral-600 dark:bg-neutral-800">
            </label>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" data-counselor-auth-cancel class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold hover:bg-neutral-50 dark:border-neutral-600 dark:hover:bg-neutral-800">Cancel</button>
                <button type="submit" value="confirm" class="rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">Continue</button>
            </div>
        </form>
    </dialog>

    
                    <div
                        id="deactivate-modal"
                        class="fixed inset-0 z-50 hidden"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="deactivate-modal-title"
                    >
                        {{-- Modal backdrop --}}
                        <div
                            class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                            data-deactivate-cancel
                        ></div>

                        {{-- Modal content --}}
                        <div
                            class="relative mx-auto mt-24 w-[calc(100%-2rem)] max-w-md
                            rounded-2xl border border-neutral-200 bg-white p-6
                            shadow-2xl
                            dark:border-zinc-700 dark:bg-zinc-900"
                        >
                            {{-- Modal heading --}}
                            <h2
                                id="deactivate-modal-title"
                                class="text-xl font-bold text-slate-900 dark:text-zinc-100"
                            >
                                Deactivate account?
                            </h2>

                            {{-- Confirmation message --}}
                            <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-zinc-300">
                                Are you sure you want to deactivate
                                <span
                                    id="deactivate-user-name"
                                    class="font-bold text-slate-900 dark:text-white"
                                ></span>?
                                They will no longer be able to access their account.
                            </p>

                            {{-- Modal actions --}}
                            <div class="mt-7 flex justify-end gap-3">

                                {{-- Cancel button --}}
                                <button
                                    type="button"
                                    data-deactivate-cancel
                                    class="rounded-lg border border-neutral-300
                                    bg-white px-4 py-2.5 text-sm font-semibold
                                    text-neutral-700 transition-colors
                                    hover:bg-neutral-100
                                    focus:outline-none focus:ring-2 focus:ring-neutral-400
                                    focus:ring-offset-2
                                    dark:border-zinc-600 dark:bg-zinc-800
                                    dark:text-zinc-200 dark:hover:bg-zinc-700
                                    dark:focus:ring-offset-zinc-900"
                                >
                                    Cancel
                                </button>

                                {{-- Confirm deactivation button --}}
                     <button
                        type="button"
                        id="deactivate-confirm"
                        style="background-color: #dc2626; color: #ffffff;"
                        class="rounded-lg border border-red-700 px-4 py-2.5
                            text-sm font-semibold transition-colors
                            hover:border-red-800 hover:bg-red-700
                            focus:outline-none focus:ring-2 focus:ring-red-500
                            focus:ring-offset-2
                            dark:border-red-500 dark:bg-red-600 dark:text-white
                            dark:hover:bg-red-500 dark:focus:ring-offset-zinc-900"
                    >
                        Deactivate
                    </button>

                            </div>
                        </div>
                    </div>

</x-layouts::app>

<script>
    (() => {
        const initializeTeacherManagement = () => {
        const studentSearch = document.getElementById('manage_student_search');
        if (studentSearch) {
            const courseGroups = Array.from(document.querySelectorAll('[data-college-group]'));
            const visibleCount = document.getElementById('manage_student_count');
            const noMatches = document.getElementById('manage_no_student_matches');

            studentSearch.addEventListener('input', () => {
                const query = studentSearch.value.trim().toLocaleLowerCase();
                let matchingStudents = 0;

                courseGroups.forEach((group) => {
                    const cards = Array.from(group.querySelectorAll('.manage-student-card'));
                    let groupCount = 0;
                    cards.forEach((card) => {
                        const matches = card.dataset.search.includes(query);
                        card.hidden = !matches;
                        if (matches) groupCount += 1;
                    });
                    group.hidden = groupCount === 0;
                    group.querySelector('[data-group-count]').textContent = groupCount;
                    group.querySelectorAll('[data-year-group]').forEach((yearGroup) => {
                        yearGroup.hidden = !yearGroup.querySelector('.manage-student-card:not([hidden])');
                    });
                    if (query && groupCount > 0) group.open = true;
                    matchingStudents += groupCount;
                });

                visibleCount.textContent = matchingStudents;
                noMatches.classList.toggle('hidden', matchingStudents > 0);
            });
        }

        const modal = document.getElementById('deactivate-modal');
        const userName = document.getElementById('deactivate-user-name');
        const confirmButton = document.getElementById('deactivate-confirm');
        let formId = null;

        const closeModal = () => {
            modal.classList.add('hidden');
            formId = null;
        };

        document.querySelectorAll('[data-deactivate-trigger]').forEach((button) => {
            button.addEventListener('click', () => {
                formId = button.dataset.formId;
                userName.textContent = button.dataset.userName;
                modal.classList.remove('hidden');
                confirmButton.focus();
            });
        });

        document.querySelectorAll('[data-deactivate-cancel]').forEach((button) => {
            button.addEventListener('click', closeModal);
        });

        confirmButton?.addEventListener('click', () => {
            if (formId) {
                document.getElementById(formId).submit();
            }
        });

        const counselorPasswordModal = document.getElementById('counselor-password-modal');
        const counselorPasswordDialogForm = document.getElementById('counselor-password-dialog-form');
        const counselorPasswordInput = document.getElementById('counselor-password-modal-input');
        const counselorPasswordMessage = document.getElementById('counselor-password-modal-message');
        let counselorActionForm = null;
        let counselorAccountRole = null;

        if (counselorPasswordModal && counselorPasswordDialogForm && counselorPasswordInput && counselorPasswordModal.dataset.initialized !== 'true') {
            counselorPasswordModal.dataset.initialized = 'true';

            document.querySelectorAll('[data-counselor-auth-trigger]').forEach((button) => {
                if (button.dataset.authBound === 'true') return;

                button.dataset.authBound = 'true';
                button.addEventListener('click', () => {
                    counselorActionForm = button.closest('form');
                    counselorAccountRole = button.dataset.accountRole || null;
                    counselorPasswordMessage.textContent = button.dataset.authAction === 'decline'
                        ? 'Enter your counselor account password to confirm that you are authorized to decline this account request.'
                        : `Enter your counselor account password before approving this account as a ${counselorAccountRole}.`;
                    counselorPasswordInput.value = '';
                    counselorPasswordModal.showModal();
                    counselorPasswordInput.focus();
                });
            });

            counselorPasswordDialogForm.addEventListener('submit', (event) => {
                event.preventDefault();
                if (!counselorActionForm) return;

                const passwordField = counselorActionForm.querySelector('[data-counselor-password-input]');
                const roleField = counselorActionForm.querySelector('[data-account-role-input]');
                if (passwordField) passwordField.value = counselorPasswordInput.value;
                if (roleField && counselorAccountRole) roleField.value = counselorAccountRole;

                counselorPasswordModal.close();
                counselorActionForm.submit();
            });

            document.querySelectorAll('[data-counselor-auth-cancel]').forEach((button) => {
                button.addEventListener('click', () => counselorPasswordModal.close());
            });

            counselorPasswordModal.addEventListener('close', () => {
                counselorPasswordInput.value = '';
                counselorActionForm = null;
                counselorAccountRole = null;
            });
        }

        const photoDialog = document.getElementById('teacher-photo-preview');
        const photoImage = photoDialog?.querySelector('[data-teacher-photo-image]');
        const photoError = photoDialog?.querySelector('[data-teacher-photo-error]');

        if (photoDialog && photoImage && photoError && photoDialog.dataset.initialized !== 'true') {
            photoDialog.dataset.initialized = 'true';
            photoImage.addEventListener('load', () => {
                photoImage.hidden = false;
            });
            photoImage.addEventListener('error', () => {
                photoError.hidden = false;
            });
            photoDialog.querySelector('[data-close-teacher-photo-preview]')?.addEventListener('click', () => {
                photoDialog.close();
            });
            photoDialog.addEventListener('click', (event) => {
                if (event.target === photoDialog) photoDialog.close();
            });
            photoDialog.addEventListener('close', () => {
                photoImage.removeAttribute('src');
                photoImage.hidden = true;
                photoError.hidden = true;
            });
        }

        document.querySelectorAll('[data-teacher-photo-preview]').forEach((link) => {
            if (link.dataset.previewBound === 'true') return;

            link.dataset.previewBound = 'true';
            link.addEventListener('click', (event) => {
                event.preventDefault();
                if (!photoDialog || !photoImage || !photoError) return;

                photoImage.hidden = true;
                photoError.hidden = true;
                photoImage.alt = link.dataset.photoAlt || 'Teacher ID photo preview';
                photoImage.src = link.href;
                if (typeof photoDialog.showModal === 'function') {
                    photoDialog.showModal();
                } else {
                    window.open(link.href, '_blank', 'noopener');
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
        };

        initializeTeacherManagement();
        document.addEventListener('DOMContentLoaded', initializeTeacherManagement);
        document.addEventListener('livewire:navigated', initializeTeacherManagement);
    })();
</script>
