<x-dashboard-layout title="Attendance Reports">
    @php
        $reportAction = $selectedEmployee ? route('reports.attendance.employee', $selectedEmployee) : route('reports.attendance');
        $periodLabel = \Carbon\Carbon::parse($filters['from'])->format('M j, Y').' – '.\Carbon\Carbon::parse($filters['to'])->format('M j, Y');
        $formatMinutes = static fn (int $minutes): string => sprintf('%dh %02dm', intdiv($minutes, 60), $minutes % 60);
    @endphp
    <div class="attendance-report mx-auto max-w-7xl space-y-6 pb-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                @if ($selectedEmployee)
                    <a href="{{ route('reports.attendance', $filters) }}" class="dashboard-link">← Back to employees</a>
                    <p class="dashboard-eyebrow mt-4">Employee attendance</p>
                    <h1 class="dashboard-title">{{ $selectedEmployee->first_name }} {{ $selectedEmployee->last_name }}</h1>
                    <p class="dashboard-description">{{ $selectedEmployee->employee_number }} · {{ $selectedEmployee->department?->name ?? 'No department' }}</p>
                @else
                    <p class="dashboard-eyebrow">Reports / Attendance</p>
                    <h1 class="dashboard-title">Attendance report</h1>
                    <p class="dashboard-description">Review employee attendance, working hours, and exceptions.</p>
                @endif
            </div>
            <a href="{{ route('reports.attendance.export', array_merge(request()->query(), $selectedEmployee ? ['employee_id' => $selectedEmployee->id] : [])) }}" class="dashboard-action dashboard-action-outline">
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0-4-4m4 4 4-4M4 17v3h16v-3"/></svg>
                Export CSV
            </a>
        </header>

        @if ($errors->any())
            <div role="alert" class="attendance-report-errors"><p class="font-semibold">Check your report filters.</p><ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <section class="attendance-report-panel" aria-labelledby="attendance-filters-heading">
            <div class="attendance-panel-heading"><h2 id="attendance-filters-heading" class="font-semibold">Report filters</h2><span class="attendance-caption">Choose the period and records to include</span></div>
            <form method="GET" action="{{ $reportAction }}" class="attendance-filter-form">
                <div class="attendance-filter-fields">
                    <div><label for="date-trigger-from" class="attendance-field-label">From date</label><x-workspace-date-picker name="from" :value="$filters['from']" title="Select start date" :years="range(now()->year - 10, now()->year + 10)" /></div>
                    <div><label for="date-trigger-to" class="attendance-field-label">To date</label><x-workspace-date-picker name="to" :value="$filters['to']" title="Select end date" :years="range(now()->year - 10, now()->year + 10)" /></div>
                    <div><label for="attendance-department" class="attendance-field-label">Department</label><select id="attendance-department" name="department_id" class="attendance-filter-select"><option value="">All departments</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected($filters['department_id'] === $department->id)>{{ $department->name }}</option>@endforeach</select></div>
                    <div><label for="attendance-status" class="attendance-field-label">Attendance status</label><select id="attendance-status" name="status" class="attendance-filter-select"><option value="">All statuses</option>@foreach (['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'on-leave' => 'On leave'] as $value => $label)<option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>@endforeach</select></div>
                </div>
                <div class="attendance-filter-actions"><p class="attendance-caption">Summary and export use the applied filters.</p><div class="flex flex-wrap items-center gap-4"><a href="{{ $reportAction }}" class="dashboard-link">Reset filters</a><button type="submit" class="dashboard-action">Apply filters</button></div></div>
            </form>
        </section>

        <section aria-labelledby="attendance-summary-heading" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2"><h2 id="attendance-summary-heading" class="text-sm font-semibold">Period overview</h2><p class="attendance-caption">{{ $periodLabel }}</p></div>
            <dl class="attendance-summary-strip">
                <div><dt>Attendance records</dt><dd><strong>{{ number_format($summary['records']) }}</strong><span>in this period</span></dd></div>
                <div><dt>Completed workdays</dt><dd><strong>{{ number_format($summary['completed']) }}</strong><span>with a recorded time out</span></dd></div>
                <div><dt>Late arrivals</dt><dd><strong>{{ number_format($summary['late']) }}</strong><span>clock-ins marked late</span></dd></div>
                <div><dt>Early departures</dt><dd><strong>{{ number_format($summary['early_departures']) }}</strong><span>recorded before 5:00 PM</span></dd></div>
                <div><dt>Paid work time</dt><dd><strong>{{ $formatMinutes($summary['paid_minutes']) }}</strong><span>{{ $formatMinutes($summary['overtime_minutes']) }} overtime included</span></dd></div>
            </dl>
        </section>

        @if ($selectedEmployee)
            <section class="attendance-report-panel attendance-results" aria-labelledby="attendance-results-heading">
                <div class="attendance-panel-heading"><div><h2 id="attendance-results-heading" class="font-semibold">Attendance history</h2><p class="attendance-caption mt-1">Recorded workdays for this employee within the applied filters.</p></div><span class="attendance-count">{{ $attendances->total() }} records</span></div>
                <div class="attendance-table-scroll"><table class="attendance-data-table"><caption class="sr-only">Attendance records for {{ $selectedEmployee->first_name }} {{ $selectedEmployee->last_name }}, {{ $periodLabel }}</caption><thead><tr><th scope="col">Workday</th><th scope="col">Clock in / out</th><th scope="col">Paid time</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Details</span></th></tr></thead><tbody>
                    @forelse ($attendances as $attendance)
                        <tr><td class="whitespace-nowrap font-semibold">{{ $attendance->date?->format('M j, Y') }}</td><td class="whitespace-nowrap">{{ $attendance->formattedTimeIn() ?? '—' }} – {{ $attendance->formattedTimeOut() ?? '—' }}</td><td class="whitespace-nowrap font-semibold">{{ $attendance->workedDuration() ?? 'In progress' }}</td><td><span class="attendance-status" data-status="{{ $attendance->status }}">{{ Str::headline($attendance->status) }}</span></td><td><details class="attendance-record-details"><summary class="dashboard-link cursor-pointer whitespace-nowrap">View details</summary><dl class="attendance-record-facts"><div><dt>Overtime</dt><dd>{{ $attendance->formattedOvertimeIn() ?? '—' }} – {{ $attendance->formattedOvertimeOut() ?? '—' }}</dd></div><div><dt>Arrangement</dt><dd>{{ $attendance->wfhRequest ? 'Work From Home' : 'Office / on-site' }}</dd></div><div><dt>Regular time</dt><dd>{{ $attendance->regularWorkedMinutes() === null ? '—' : $formatMinutes($attendance->regularWorkedMinutes()) }}</dd></div><div><dt>Overtime total</dt><dd>{{ $attendance->overtimeMinutes() === null ? '—' : $formatMinutes($attendance->overtimeMinutes()) }}</dd></div><div><dt>Departure</dt><dd>{{ $attendance->early_out ? 'Early departure' : 'Regular' }}</dd></div></dl></details></td></tr>
                    @empty
                        <tr><td colspan="5"><div class="attendance-empty"><span class="attendance-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3v4m8-4v4M4 10h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1m4 9h6"/></svg></span><h3 class="font-semibold">No attendance records found</h3><p>Try a wider date range or a different status.</p><a href="{{ $reportAction }}" class="dashboard-link">Reset filters →</a></div></td></tr>
                    @endforelse
                </tbody></table></div>
                @if ($attendances->hasPages())<div class="attendance-pagination">{{ $attendances->links() }}</div>@endif
            </section>
        @else
            <section class="attendance-report-panel attendance-results" aria-labelledby="attendance-results-heading">
                <div class="attendance-panel-heading"><div><h2 id="attendance-results-heading" class="font-semibold">Employee attendance</h2><p class="attendance-caption mt-1">Employees with records matching the applied filters. Select one to review their history.</p></div><span class="attendance-count">{{ $employees->count() }} employees</span></div>
                @if ($employees->isNotEmpty())
                    <div class="attendance-table-scroll"><table class="attendance-data-table"><caption class="sr-only">Employees with attendance records, {{ $periodLabel }}</caption><thead><tr><th scope="col">Employee</th><th scope="col">Employee ID</th><th scope="col">Department</th><th scope="col"><span class="sr-only">Open employee attendance</span></th></tr></thead><tbody>
                        @foreach ($employees as $employee)
                            <tr><td><div class="flex items-center gap-3"><span class="attendance-employee-initials" aria-hidden="true">{{ mb_strtoupper(mb_substr($employee->first_name, 0, 1).mb_substr($employee->last_name, 0, 1)) }}</span><span class="font-semibold">{{ $employee->first_name }} {{ $employee->last_name }}</span></div></td><td>{{ $employee->employee_number }}</td><td>{{ $employee->department?->name ?? 'No department' }}</td><td class="text-right"><a href="{{ route('reports.attendance.employee', array_merge(['employee' => $employee], $filters)) }}" class="dashboard-link whitespace-nowrap" aria-label="View attendance for {{ $employee->first_name }} {{ $employee->last_name }}">View attendance →</a></td></tr>
                        @endforeach
                    </tbody></table></div>
                @else
                    <div class="attendance-empty"><span class="attendance-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3v4m8-4v4M4 10h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1m4 9h6"/></svg></span><h3 class="font-semibold">No employees found</h3><p>No attendance records match this period and these filters.</p><a href="{{ $reportAction }}" class="dashboard-link">Reset filters →</a></div>
                @endif
            </section>
        @endif
    </div>
</x-dashboard-layout>
