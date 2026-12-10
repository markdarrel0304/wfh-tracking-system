@php
    $approvedToday = $calendarRequests->first(fn ($request) => today()->betweenIncluded($request->date_from, $request->date_to));
    $weekStart = today()->startOfWeek();
    $weekDays = collect(range(0, 6))->map(fn ($offset) => $weekStart->copy()->addDays($offset));
    $approvedWeekDays = $weekDays->filter(fn ($date) => $calendarRequests->contains(fn ($request) => $date->betweenIncluded($request->date_from, $request->date_to)))->count();
    $finished = $todayRecord?->time_out !== null;
    $started = $todayRecord?->time_in !== null;
    $workdayHeading = $finished ? 'Your workday is complete' : ($started ? 'Your workday is in progress' : ($approvedToday ? 'Ready for your workday?' : 'Plan your next workday'));
    $workdayDescription = $finished ? 'Your attendance is recorded. Share your accomplishments when you’re ready.' : ($started ? 'Manage your attendance, then submit your report when your work is done.' : ($approvedToday ? 'Your WFH day is approved. Open attendance to get started.' : ($pendingRequestCount ? 'You have a request waiting for review. Check its status before planning another day.' : 'Request a WFH day and wait for approval before recording remote attendance.')));
    $primaryUrl = $finished ? route('accomplishments.reports') : (($started || $approvedToday) ? route('attendance.time-in-out') : ($pendingRequestCount ? route('wfh.my-requests') : route('wfh.requests.create')));
    $primaryLabel = $finished ? 'Submit accomplishment report' : ($started ? 'Manage attendance' : ($approvedToday ? 'Start your workday' : ($pendingRequestCount ? 'View my requests' : 'Request WFH')));
    $dashboardConfig = [
        'today' => today()->toDateString(),
        'days' => $weekDays->map(fn ($date) => $date->toDateString())->all(),
        'dayDetails' => $weekDays->mapWithKeys(function ($date) use ($calendarRequests) {
            $request = $calendarRequests->first(fn ($request) => $date->betweenIncluded($request->date_from, $request->date_to));

            return [$date->toDateString() => [
                'label' => $date->format('D, M j'),
                'description' => $request ? 'Approved WFH · '.\Carbon\Carbon::parse($request->start_time)->format('g:i A').' – '.\Carbon\Carbon::parse($request->end_time)->format('g:i A') : 'No approved WFH for this day.',
                'url' => route('my-work-schedule', ['date' => $date->toDateString()]),
            ]];
        })->all(),
        'requests' => $recentRequests->map(fn ($request) => ['id' => $request->id, 'status' => $request->status])->all(),
    ];
@endphp

<div class="employee-command-dashboard space-y-6" x-data="employeeDashboard({{ Illuminate\Support\Js::from($dashboardConfig) }})">
    <div class="employee-overview-layout">
        <section class="employee-workday-card" aria-labelledby="workday-heading">
            <div class="flex flex-wrap items-center justify-between gap-3"><p class="dashboard-eyebrow">Today · {{ today()->format('D, M j') }}</p><span class="employee-workday-status" data-state="{{ $finished ? 'finished' : ($started ? 'started' : 'waiting') }}">{{ $todayStatus }}</span></div>
            <h2 id="workday-heading" class="employee-workday-title">{{ $workdayHeading }}</h2>
            <p class="employee-workday-description">{{ $workdayDescription }}</p>
            <dl class="employee-workday-facts">
                <div><dt>WFH schedule</dt><dd>{{ $approvedToday ? \Carbon\Carbon::parse($approvedToday->start_time)->format('g:i A').' – '.\Carbon\Carbon::parse($approvedToday->end_time)->format('g:i A') : 'No approved WFH today' }}</dd></div>
                <div><dt>Clock in</dt><dd>{{ $todayRecord?->formattedTimeIn() ?? 'Not recorded' }}</dd></div>
                <div><dt>Clock out</dt><dd>{{ $todayRecord?->formattedTimeOut() ?? 'Not recorded' }}</dd></div>
            </dl>
            <div class="employee-workday-footer"><a href="{{ $primaryUrl }}" class="dashboard-action">{{ $primaryLabel }}<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5-5 5 5-5 5"/></svg></a><a href="{{ $finished ? route('attendance.time-in-out') : route('accomplishments.reports') }}" class="dashboard-link">{{ $finished ? 'View attendance' : 'Submit a report' }}</a></div>
        </section>

        <aside class="employee-week-card" aria-labelledby="employee-week-heading">
            <div class="flex flex-wrap items-center justify-between gap-3"><h2 id="employee-week-heading" class="text-base font-semibold">This week</h2><a href="{{ route('my-work-schedule') }}" class="dashboard-link">My Schedule →</a></div>
            <p class="employee-overview-caption mt-1">{{ $weekStart->format('M j') }} – {{ $weekStart->copy()->addDays(6)->format('M j, Y') }}</p>
            <div class="employee-week-strip" aria-label="This week’s approved WFH days">
                @foreach ($weekDays as $date)
                    @php($hasWfh = $calendarRequests->contains(fn ($request) => $date->betweenIncluded($request->date_from, $request->date_to)))
                    <a href="{{ route('my-work-schedule', ['date' => $date->toDateString()]) }}" data-dashboard-day="{{ $date->toDateString() }}" @click.prevent="selectDay('{{ $date->toDateString() }}')" @keydown="handleDayKey($event, {{ $loop->index }})" :class="{ 'is-selected': selectedDate === '{{ $date->toDateString() }}' }" :aria-current="selectedDate === '{{ $date->toDateString() }}' ? 'date' : null" @class(['employee-week-day', 'is-today' => $date->isToday(), 'has-wfh' => $hasWfh]) aria-label="{{ $date->format('F j, Y') }}{{ $hasWfh ? ', approved WFH' : '' }}"><span>{{ $date->format('D') }}</span><strong>{{ $date->format('j') }}</strong><small>{{ $hasWfh ? 'WFH' : '—' }}</small></a>
                @endforeach
            </div>
            <p class="employee-overview-caption mt-3">{{ $approvedWeekDays }} approved WFH {{ $approvedWeekDays === 1 ? 'day' : 'days' }} this week</p>
            <div class="employee-selected-day" x-cloak aria-live="polite" aria-atomic="true">
                <div class="flex flex-wrap items-center justify-between gap-2"><strong class="text-xs" x-text="selectedDay?.label"></strong><button :class="{ 'invisible': selectedDate === today }" :disabled="selectedDate === today" type="button" @click="selectDay(today)" class="dashboard-link">Today</button></div>
                <p class="employee-overview-caption mt-2" x-text="selectedDay?.description"></p>
                <a href="{{ route('my-work-schedule', ['date' => today()->toDateString()]) }}" :href="selectedDay?.url" class="dashboard-link mt-2 inline-block">Open day details →</a>
            </div>
            <div class="employee-overview-shortcuts"><a href="{{ route('wfh.requests.create') }}">Request WFH <span aria-hidden="true">→</span></a><a href="{{ route('documents.index') }}">Documents <span aria-hidden="true">→</span></a><a href="{{ route('attendance.time-in-out') }}">Attendance <span aria-hidden="true">→</span></a></div>
        </aside>
    </div>

    <section class="employee-activity-card" aria-labelledby="employee-activity-heading">
        <div class="employee-activity-heading"><div><h2 id="employee-activity-heading" class="text-base font-semibold">Your activity</h2><p class="employee-overview-caption mt-1">Recent requests and workspace updates</p></div><div class="employee-activity-switch" aria-label="Activity view"><button type="button" id="activity-requests-button" @click="setActivity('requests')" :aria-pressed="activity === 'requests'" aria-controls="activity-requests">Requests <span>{{ $myWfhRequests }}</span></button><button type="button" id="activity-updates-button" @click="setActivity('updates')" :aria-pressed="activity === 'updates'" aria-controls="activity-updates">Updates</button></div></div>
        <div id="activity-requests" x-show="activity === 'requests'" role="region" aria-labelledby="activity-requests-button">
            <div class="employee-activity-meta"><p>{{ $pendingRequestCount }} pending {{ $pendingRequestCount === 1 ? 'request' : 'requests' }} · showing the latest {{ $recentRequests->count() }}</p><a href="{{ route('wfh.my-requests') }}" class="dashboard-link">View all requests →</a></div>
            @if ($recentRequests->isNotEmpty())
                <div x-cloak class="employee-request-filters"><label for="dashboard-request-status">Filter recent requests</label><select id="dashboard-request-status" x-model="requestStatus"><option value="all">All statuses</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="cancelled">Cancelled</option></select><span class="employee-overview-caption" aria-live="polite" x-text="filteredRequests.length + ' matching requests'"></span></div>
                <div x-cloak x-show="filteredRequests.length === 0" class="employee-activity-empty"><p class="employee-overview-caption">No recent requests match this status.</p><button type="button" @click="requestStatus = 'all'" class="dashboard-link">Show all</button></div>
                <div class="employee-activity-table-wrap" x-show="filteredRequests.length > 0"><table class="employee-activity-table"><caption class="sr-only">Your recent WFH requests</caption><thead><tr><th scope="col">WFH day</th><th scope="col">Requested hours</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Details</span></th></tr></thead><tbody>@foreach ($recentRequests as $wfhRequest)<tr x-show="showRequest({{ $wfhRequest->id }})"><td><strong>{{ $wfhRequest->date_from->format('M j, Y') }}@if (! $wfhRequest->date_from->isSameDay($wfhRequest->date_to)) – {{ $wfhRequest->date_to->format('M j, Y') }}@endif</strong></td><td>{{ \Carbon\Carbon::parse($wfhRequest->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($wfhRequest->end_time)->format('g:i A') }}</td><td><span class="employee-activity-status" data-status="{{ $wfhRequest->status }}">{{ ucfirst($wfhRequest->status) }}</span></td><td><a href="{{ route('wfh.requests.show', $wfhRequest) }}" class="dashboard-link" aria-label="View WFH request for {{ $wfhRequest->date_from->format('F j, Y') }}">View details →</a></td></tr>@endforeach</tbody></table></div>
            @else
                <div class="employee-activity-empty"><span class="employee-activity-empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3v4m8-4v4M4 10h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1m4 9h6"/></svg></span><div><h3 class="text-sm font-semibold">No requests yet</h3><p class="employee-overview-caption mt-1">Your WFH requests and their review status will appear here.</p></div></div>
            @endif
        </div>
        <div id="activity-updates" x-cloak x-show="activity === 'updates'" role="region" aria-labelledby="activity-updates-button">
            <div class="employee-activity-meta"><p>Your latest notifications</p><a href="{{ route('notifications.index') }}" class="dashboard-link">View all updates →</a></div>
            @forelse ($dashboardNotifications as $notification)
                <details class="employee-update-disclosure"><summary><strong>{{ $notification->data['title'] ?? 'Workspace update' }}</strong><time class="employee-overview-caption" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time><span aria-hidden="true">⌄</span></summary><div><p class="employee-update-full-message">{{ $notification->data['message'] ?? '' }}</p><a href="{{ route('notifications.show', $notification) }}" class="dashboard-link mt-3 inline-block">Open notification →</a></div></details>
            @empty
                <div class="employee-activity-empty"><div><h3 class="text-sm font-semibold">You’re all caught up</h3><p class="employee-overview-caption mt-1">Updates to your requests and reports will appear here.</p></div></div>
            @endforelse
        </div>
    </section>
</div>
