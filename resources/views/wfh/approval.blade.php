<x-dashboard-layout title="WFH Approvals">
    <div id="approval-workspace" class="mx-auto max-w-7xl">
        <header class="dashboard-intro">
            <p class="dashboard-eyebrow">Admin review</p>
            <h1 class="dashboard-title">A little planning. A better workday.</h1>
            <p class="dashboard-description">Review your team’s work from home plans, all in one place.</p>
        </header>
        @if (session('approval_success'))<p role="status" class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('approval_success') }}</p>@endif
        @if (session('approval_error'))<p role="alert" class="mt-4 rounded-xl bg-rose-50 p-4 text-sm text-rose-800">{{ session('approval_error') }}</p>@endif
        <div class="dashboard-columns">
            <div class="min-w-0">
                @include('dashboard.month-calendar')
                <section class="mt-7">
                    <h2 class="dashboard-section-title">Review shortcuts</h2>
                    <div class="mt-4 grid gap-3">
                        @if (auth()->user()->role !== 'admin')
                            <a href="{{ route('wfh.my-requests') }}" class="dashboard-priority"><span aria-hidden="true">↗</span><span>My WFH requests</span><span class="ml-auto" aria-hidden="true">→</span></a>
                        @endif
                        <a href="{{ route('approvals.attendance-corrections') }}" class="dashboard-priority"><span aria-hidden="true">◷</span><span>Attendance corrections</span><span class="ml-auto" aria-hidden="true">→</span></a>
                        <a href="{{ route('approvals.accomplishment-reports') }}" class="dashboard-priority"><span aria-hidden="true">✓</span><span>Accomplishment reports</span><span class="ml-auto" aria-hidden="true">→</span></a>
                    </div>
                </section>
            </div>
            <div class="min-w-0">
                <section>
                    <div class="flex items-center justify-between gap-3"><h2 class="dashboard-section-title">WFH approvals</h2><span class="dashboard-status bg-amber-50 text-amber-700">{{ $pendingRequests->count() }} pending</span></div>
                    <div class="dashboard-notice">
                        <p class="text-xl font-semibold">{{ $pendingRequests->isEmpty() ? 'All caught up. Nicely done.' : 'Your team’s next workday starts here.' }}</p>
                        <p class="mt-2 text-sm leading-6 text-green-50">{{ $pendingRequests->isEmpty() ? 'There are no WFH requests waiting for review.' : 'Open a request to review its details and record a decision. Requests are shown oldest first.' }}</p>
                        <a href="{{ route('dashboard') }}" class="dashboard-notice-action">Back to your overview →</a>
                    </div>
                </section>
                <section class="mt-7">
                    <h2 class="dashboard-section-title">Awaiting review</h2>
                    <div class="mt-4 grid gap-3">
                        @forelse ($pendingRequests as $wfhRequest)
                            <a href="{{ route('wfh.approval.review', $wfhRequest) }}" class="dashboard-request approval-request">
                                <span class="workspace-person-avatar" aria-hidden="true">{{ mb_substr($wfhRequest->employee->first_name, 0, 1) }}</span>
                                <span class="min-w-0 flex-1"><strong class="block text-sm text-slate-900">{{ $wfhRequest->employee->first_name }} {{ $wfhRequest->employee->last_name }}</strong><span class="mt-1 block text-xs text-slate-500">{{ $wfhRequest->employee->department?->name ?? 'No department' }} · {{ $wfhRequest->request_type }}</span><span class="mt-2 block text-xs text-slate-600">{{ $wfhRequest->date_from->format('M j') }} – {{ $wfhRequest->date_to->format('M j, Y') }} · {{ date('g:i A', strtotime($wfhRequest->start_time)) }} – {{ date('g:i A', strtotime($wfhRequest->end_time)) }}</span><span class="mt-1 block text-xs text-slate-500">Submitted {{ $wfhRequest->created_at->format('M j, g:i A') }}</span></span>
                                <span class="dashboard-status bg-amber-50 text-amber-700">Review request →</span>
                            </a>
                        @empty
                            <p class="dashboard-empty">Nothing waiting on you. New WFH requests will appear here.</p>
                        @endforelse
                    </div>
                </section>
                <section class="mt-7">
                    <h2 class="dashboard-section-title">Recent decisions</h2>
                    <div class="dashboard-timeline">
                        @forelse ($recentDecisions as $wfhRequest)
                            <div class="workspace-decision"><span class="flex flex-wrap items-center justify-between gap-2"><strong class="text-sm text-slate-900">{{ $wfhRequest->employee->first_name }} {{ $wfhRequest->employee->last_name }}</strong><span class="dashboard-status {{ $wfhRequest->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ ucfirst($wfhRequest->status) }}</span></span><span class="mt-1 block text-xs text-slate-500">{{ $wfhRequest->date_from->format('M j') }} – {{ $wfhRequest->date_to->format('M j, Y') }}</span>@if ($wfhRequest->status === 'approved') @can('reschedule', $wfhRequest)<a href="{{ route('wfh.approval.review', $wfhRequest) }}" class="dashboard-link mt-2 inline-block">Change WFH day →</a>@endcan @endif @if ($wfhRequest->remarks)<span class="mt-1 block text-xs leading-5 text-slate-500">{{ $wfhRequest->remarks }}</span>@endif</div>
                        @empty
                            <p class="dashboard-empty">No decisions have been recorded yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-dashboard-layout>
