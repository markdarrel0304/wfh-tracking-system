<div class="admin-dashboard space-y-7">
    <section class="admin-attention-panel" aria-labelledby="admin-attention-heading">
        <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 id="admin-attention-heading" class="dashboard-section-title">What needs attention</h2><p class="admin-tools-caption">Start with requests waiting for your review.</p></div><span class="admin-pending-total">{{ $pendingWfhRequests + $pendingAttendanceCorrections + $pendingAccomplishmentReports }} pending</span></div>
        <div class="admin-review-links">
            <a href="{{ route('wfh.approval') }}"><span><strong>WFH requests</strong><small>Review requested workdays</small></span><b>{{ $pendingWfhRequests }}</b><span aria-hidden="true">→</span></a>
            <a href="{{ route('approvals.attendance-corrections') }}"><span><strong>Attendance corrections</strong><small>Check requested time changes</small></span><b>{{ $pendingAttendanceCorrections }}</b><span aria-hidden="true">→</span></a>
            <a href="{{ route('approvals.accomplishment-reports') }}"><span><strong>Accomplishments</strong><small>Review submitted work</small></span><b>{{ $pendingAccomplishmentReports }}</b><span aria-hidden="true">→</span></a>
        </div>
    </section>

    <div class="admin-operations-summary"><a href="{{ route('employees.index') }}"><strong>{{ $employeeCount }}</strong><span>Total employees</span><span aria-hidden="true">↗</span></a><a href="{{ route('reports.attendance', ['from' => today()->toDateString(), 'to' => today()->toDateString()]) }}"><strong>{{ $todayAttendance }}</strong><span>Attendance today</span><span aria-hidden="true">↗</span></a></div>

    <x-admin-tools mode="directory" />

    <div class="admin-review-queues">
        <section class="admin-queue-panel" aria-labelledby="admin-wfh-heading">
            <div class="flex items-center justify-between gap-3"><h2 id="admin-wfh-heading" class="text-base font-semibold">Pending WFH requests</h2><a class="dashboard-link" href="{{ route('wfh.approval') }}">View all →</a></div>
            <div class="mt-4 grid gap-3">
                @forelse ($recentPendingWfhRequests as $request)
                    <a href="{{ route('wfh.approval.review', $request) }}" class="dashboard-request"><span><strong class="block text-sm">{{ $request->employee->first_name }} {{ $request->employee->last_name }}</strong><span class="admin-tools-caption">{{ $request->date_from->format('M j') }} – {{ $request->date_to->format('M j, Y') }}</span></span><span class="dashboard-link">Review →</span></a>
                @empty
                    <p class="admin-tools-empty">No WFH requests are waiting for review.</p>
                @endforelse
            </div>
        </section>
        <section class="admin-queue-panel" aria-labelledby="admin-reports-heading">
            <div class="flex items-center justify-between gap-3"><h2 id="admin-reports-heading" class="text-base font-semibold">Accomplishments to review</h2><a class="dashboard-link" href="{{ route('approvals.accomplishment-reports') }}">View all →</a></div>
            <div class="mt-4 grid gap-3">
                @forelse ($recentPendingReports as $report)
                    <a href="{{ route('approvals.accomplishment-reports') }}" class="dashboard-request"><span class="min-w-0"><strong class="block break-words text-sm">{{ $report->title ?? $report->dailyTask?->title ?? 'Accomplishment' }}</strong><span class="admin-tools-caption">{{ $report->employee->first_name }} {{ $report->employee->last_name }} · {{ $report->date->format('M j') }}</span></span><span class="dashboard-link">Review →</span></a>
                @empty
                    <p class="admin-tools-empty">No accomplishment reports are waiting.</p>
                @endforelse
            </div>
        </section>
    </div>

    <details class="admin-queue-panel"><summary class="cursor-pointer text-sm font-semibold">Today’s attendance <span class="admin-tools-caption">({{ $todayAttendance }})</span></summary><div class="mt-4 grid gap-3">
        @forelse ($todayAttendanceRecords as $record)
            <div class="dashboard-request"><span class="text-sm">{{ $record->employee->first_name }} {{ $record->employee->last_name }}</span><span class="admin-tools-caption">{{ $record->formattedTimeIn() ?? '—' }} – {{ $record->formattedTimeOut() ?? 'In progress' }}</span></div>
        @empty
            <p class="admin-tools-empty">No attendance has been recorded today.</p>
        @endforelse
    </div></details>
</div>
