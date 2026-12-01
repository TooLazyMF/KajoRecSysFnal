<x-layouts::app :title="__('Teacher Dashboard')">
    <main class="min-h-screen bg-[#f6f5f1] p-5 text-slate-900 dark:bg-[#111712] dark:text-zinc-100 sm:p-6 lg:p-8">
        <div class="mx-auto max-w-7xl space-y-6">
            <header class="rounded-3xl border border-emerald-200 bg-gradient-to-r from-emerald-50 via-green-50 to-lime-50 p-6 shadow-[0_14px_28px_rgba(15,163,68,0.08)] dark:border-emerald-800 dark:from-zinc-900 dark:via-zinc-900 dark:to-emerald-950 sm:p-8">
                <div class="flex flex-col gap-8 lg:flex-row lg:items-start lg:justify-between">
                    <div class="max-w-2xl">
                        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700 dark:text-emerald-300">Teacher portal</p>
                        <h1 class="mt-2 text-3xl font-extrabold text-[#28643a] dark:text-[#91dfa6] sm:text-4xl">Teacher Dashboard</h1>
                        <p class="mt-3 text-base text-slate-600 dark:text-zinc-300">Refer students to the Guidance Office and track their referral progress.</p>
                    </div>
                    <div class="flex w-full flex-col gap-4 lg:w-auto lg:min-w-[18rem] lg:items-end">
                        <p class="text-sm font-medium text-slate-600 dark:text-zinc-300 lg:text-right">{{ now()->format('l, F d, Y') }}</p>
                        <div class="flex flex-wrap items-center gap-3 lg:justify-end">
                            <a href="{{ route('slips.fillup', 'student-referral-slip') }}" class="inline-flex rounded-lg bg-[#09ba44] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#079b38] dark:bg-[#20783e] dark:hover:bg-[#28894a]">Create Student Referral</a>
                            <flux:button x-data x-on:click="$flux.appearance = $flux.appearance === 'dark' ? 'light' : 'dark'" variant="ghost" size="sm" icon="sun" aria-label="Toggle light and dark theme" title="Toggle light and dark theme" />
                        </div>
                    </div>
                </div>
            </header>
            <section aria-labelledby="teacher-quick-actions" class="hidden space-y-3">
                <h2 id="teacher-quick-actions" class="text-lg font-bold text-slate-800 dark:text-zinc-100">Quick Actions</h2>
                <nav aria-label="Teacher quick actions" class="-mx-5 flex snap-x gap-3 overflow-x-auto px-5 pb-2 sm:mx-0 sm:px-0">
                    <a href="{{ route('slips.fillup', 'student-referral-slip') }}" class="min-w-[15rem] snap-start rounded-2xl border border-emerald-200 bg-white p-4 shadow-sm transition hover:border-emerald-400 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-emerald-700">
                        <span class="text-sm font-semibold text-emerald-800 dark:text-emerald-300">Create Student Referral</span>
                        <span class="mt-1 block text-xs text-slate-500 dark:text-zinc-400">Send a referral to Guidance.</span>
                    </a>
                    <a href="{{ route('teacher.referrals-sent') }}" class="min-w-[15rem] snap-start rounded-2xl border border-sky-200 bg-white p-4 shadow-sm transition hover:border-sky-400 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-sky-700">
                        <span class="text-sm font-semibold text-sky-800 dark:text-sky-300">Referral I Sent</span>
                        <span class="mt-1 block text-xs text-slate-500 dark:text-zinc-400">Track open student referrals.</span>
                    </a>
                    <a href="{{ route('teacher.students') }}" class="min-w-[15rem] snap-start rounded-2xl border border-amber-200 bg-white p-4 shadow-sm transition hover:border-amber-400 hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900 dark:hover:border-amber-700">
                        <span class="text-sm font-semibold text-amber-800 dark:text-amber-300">Students</span>
                        <span class="mt-1 block text-xs text-slate-500 dark:text-zinc-400">Browse student records.</span>
                    </a>
                </nav>
            </section>
            @if (session('status'))<div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-900 dark:border-green-900 dark:bg-green-950/50 dark:text-green-200">{{ session('status') }}</div>@endif
            @php
                $awaitingCount = $referrals->whereIn('status', ['pending', 'submitted'])->count();
                $approvedCount = $referrals->where('status', 'approved')->count();
            @endphp
            <section class="rounded-2xl border border-neutral-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:p-5">
                <h2 class="mb-4 text-lg font-bold text-slate-800 dark:text-zinc-100">Activities</h2>
                <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0 lg:grid lg:grid-cols-3 lg:overflow-visible lg:pb-0">
                    <article class="min-w-[15rem] snap-start rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-5 shadow-[0_8px_24px_rgba(15,163,68,0.07)] transition-shadow hover:shadow-[0_12px_30px_rgba(15,163,68,0.12)] dark:border-zinc-700 dark:from-zinc-900 dark:to-zinc-900 sm:min-w-0 lg:min-w-0 lg:p-6"><p class="text-sm font-medium text-emerald-700 dark:text-emerald-300">Recent Referrals</p><p class="mt-2 text-4xl font-bold">{{ $referrals->count() }}</p><a href="{{ route('teacher.referrals-sent') }}" class="mt-4 inline-block text-xs font-semibold text-[#28643a] hover:underline dark:text-[#91dfa6]">View active referrals →</a></article>
                    <article class="min-w-[15rem] snap-start rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-5 shadow-[0_8px_24px_rgba(234,179,8,0.08)] transition-shadow hover:shadow-[0_12px_30px_rgba(234,179,8,0.14)] dark:border-zinc-700 dark:from-zinc-900 dark:to-zinc-900 sm:min-w-0 lg:min-w-0 lg:p-6"><p class="text-sm font-medium text-amber-700 dark:text-amber-300">Awaiting Response</p><p class="mt-2 text-4xl font-bold">{{ $awaitingCount }}</p><a href="{{ route('teacher.referrals-sent') }}" class="mt-4 inline-block text-xs font-semibold text-[#28643a] hover:underline dark:text-[#91dfa6]">View active referrals →</a></article>
                    <article class="min-w-[15rem] snap-start rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-5 shadow-[0_8px_24px_rgba(14,165,233,0.08)] transition-shadow hover:shadow-[0_12px_30px_rgba(14,165,233,0.12)] dark:border-zinc-700 dark:from-zinc-900 dark:to-zinc-900 sm:min-w-0 lg:min-w-0 lg:p-6"><p class="text-sm font-medium text-sky-700 dark:text-sky-300">Approved Referrals</p><p class="mt-2 text-4xl font-bold">{{ $approvedCount }}</p><a href="{{ route('teacher.referral-history') }}" class="mt-4 inline-block text-xs font-semibold text-[#28643a] hover:underline dark:text-[#91dfa6]">View referral history →</a></article>
                </div>
            </section>
            <div class="grid gap-5 md:grid-cols-2">
                <section class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-6 shadow-[0_8px_24px_rgba(15,163,68,0.07)] dark:border-zinc-800 dark:from-zinc-900 dark:to-zinc-900">
                    <h2 class="text-lg font-bold">Student Referral Slip</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Create a referral and send it to the student and Guidance.</p>
                    <a href="{{ route('slips.fillup', 'student-referral-slip') }}" class="mt-4 inline-flex font-semibold text-[#28643a] hover:underline dark:text-[#91dfa6]">Create a referral →</a>
                </section>
                <section class="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-6 shadow-[0_8px_24px_rgba(14,165,233,0.08)] dark:border-zinc-800 dark:from-zinc-900 dark:to-zinc-900">
                    <h2 class="text-lg font-bold">Referral History</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">View referrals after acknowledging the issued Class Admission result.</p>
                    <a href="{{ route('teacher.referral-history') }}" class="mt-4 inline-flex font-semibold text-[#28643a] hover:underline dark:text-[#91dfa6]">View referral history →</a>
                </section>
            </div>
        </div>
    </main>
</x-layouts::app>
