@php
    use Carbon\Carbon;

    $displayMonth = Carbon::create($year, $month, 1);
    $previousMonth = $displayMonth->copy()->subMonth();
    $nextMonth = $displayMonth->copy()->addMonth();
    $requestStatuses = ['approved' => 'Approved WFH', 'pending' => 'Pending review', 'rejected' => 'Not approved'];
@endphp

<x-dashboard-layout title="My Schedule">
    <div class="unified-schedule mx-auto max-w-6xl space-y-6 pb-8" x-data="{ selectedDate: {{ Illuminate\Support\Js::from($selectedDate->toDateString()) }} }">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div><p class="dashboard-eyebrow">One place to plan your work</p><h1 class="dashboard-title">My schedule</h1><p class="dashboard-description">Your WFH requests, approved hours, and holidays.</p></div>
            <div class="flex flex-wrap gap-3"><a href="{{ route('wfh.my-requests') }}" class="dashboard-action dashboard-action-outline">My requests</a><a href="{{ route('wfh.requests.create', ['date' => $selectedDate->toDateString()]) }}" :href="{{ Illuminate\Support\Js::from(route('wfh.requests.create')) }} + '?date=' + selectedDate" class="dashboard-action">+ Request WFH</a></div>
        </header>

        <div class="unified-schedule-layout">
            <section class="unified-calendar" aria-labelledby="schedule-month-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
                    <h2 id="schedule-month-heading" class="text-lg font-semibold">{{ $displayMonth->format('F Y') }}</h2>
                    <div class="flex items-center gap-2">
                        @if ($previousMonth->year >= 2000)<a href="{{ route('my-work-schedule', ['year' => $previousMonth->year, 'month' => $previousMonth->month, 'date' => $previousMonth->toDateString()]) }}" class="schedule-month-button" aria-label="Previous month">‹</a>@endif
                        <a href="{{ route('my-work-schedule') }}" class="schedule-month-button">Today</a>
                        @if ($nextMonth->year <= 2100)<a href="{{ route('my-work-schedule', ['year' => $nextMonth->year, 'month' => $nextMonth->month, 'date' => $nextMonth->toDateString()]) }}" class="schedule-month-button" aria-label="Next month">›</a>@endif
                    </div>
                </div>
                <div class="unified-calendar-weekdays" aria-hidden="true">@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)<span>{{ $weekday }}</span>@endforeach</div>
                <div class="unified-calendar-grid" role="group" aria-label="Select a schedule day">
                    @foreach ($calendarDates as $date)
                        @php
                            $key = $date->toDateString();
                            $plan = $dayPlans[$key];
                            $requestsForDay = $dayRequests[$key];
                            $primaryRequest = $requestsForDay->firstWhere('status', 'approved') ?? $requestsForDay->firstWhere('status', 'pending') ?? $requestsForDay->first();
                            $kind = $plan['holiday'] ? 'holiday' : ($primaryRequest?->status ?? 'none');
                            $label = $plan['holiday']?->name ?? ($primaryRequest ? ($requestStatuses[$primaryRequest->status] ?? ucfirst($primaryRequest->status)) : 'No WFH scheduled');
                        @endphp
                        <a href="{{ route('my-work-schedule', ['year' => $date->year, 'month' => $date->month, 'date' => $key]) }}" @click.prevent="selectedDate = '{{ $key }}'" :aria-current="selectedDate === '{{ $key }}' ? 'date' : null" :class="{ 'is-selected': selectedDate === '{{ $key }}' }" @class(['unified-calendar-day', 'is-outside' => $date->month !== (int) $month, 'is-today' => $date->isToday()]) aria-label="{{ $date->format('l, F j, Y') }}, {{ $label }}">
                            <span class="schedule-day-number">{{ $date->day }}</span>
                            @if ($kind !== 'none')<span class="schedule-day-event" data-status="{{ $kind }}">{{ $kind === 'approved' ? 'WFH' : ($kind === 'pending' ? 'Pending' : ($kind === 'rejected' ? 'Declined' : $plan['holiday']?->name)) }}</span>@endif
                            @if ($requestsForDay->count() > 1)<span class="schedule-extra-count">{{ $requestsForDay->count() }} requests</span>@endif
                        </a>
                    @endforeach
                </div>
                <div class="unified-calendar-legend" aria-label="Calendar status guide"><span><i data-status="approved"></i> Approved WFH</span><span><i data-status="pending"></i> Pending</span><span><i data-status="rejected"></i> Not approved</span><span><i data-status="holiday"></i> Holiday</span></div>
            </section>

            <aside class="unified-day-panel" aria-label="Selected day details">
                @foreach ($calendarDates as $date)
                    @php($plan = $dayPlans[$date->toDateString()])
                    <section x-cloak x-show="selectedDate === '{{ $date->toDateString() }}'" x-transition.opacity.duration.180ms class="schedule-day-detail" aria-label="{{ $date->format('F j, Y') }} details" aria-live="polite">
                        <p class="dashboard-eyebrow">{{ $date->isToday() ? 'Today · selected day' : 'Selected day' }}</p>
                        <h2 class="mt-2 text-lg font-semibold">{{ $date->format('l, M j') }}</h2><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $date->year }}</p>
                        <div class="mt-5 space-y-3 border-t border-slate-200 pt-5 dark:border-slate-700">
                            @if ($plan['holiday'])
                                <span class="schedule-status" data-status="holiday">Company holiday</span><h3 class="font-semibold">{{ $plan['holiday']->name }}</h3><p class="text-sm text-slate-500 dark:text-slate-400">No working hours scheduled for this holiday.</p>
                            @elseif ($plan['status'] === 'work_day')
                                <span class="schedule-status" data-status="approved">Approved WFH</span><h3 class="text-sm font-semibold">Approved WFH workday</h3><p class="text-xl font-semibold">{{ Carbon::parse($plan['time_in'])->format('g:i A') }} – {{ Carbon::parse($plan['time_out'])->format('g:i A') }}</p><p class="text-xs text-slate-500 dark:text-slate-400">Approved WFH request · {{ intdiv($plan['paid_minutes'], 60) }}h {{ $plan['paid_minutes'] % 60 }}m estimated paid time</p><p class="text-xs leading-6 text-slate-500 dark:text-slate-400">Lunch break: 12:00 PM–1:00 PM. Paid time excludes this break.</p>
                            @else
                                <span class="schedule-status" data-status="none">No WFH scheduled</span><h3 class="text-sm font-semibold">{{ $date->isToday() ? 'No approved WFH schedule today' : 'No approved WFH hours' }}</h3><p class="text-xs leading-6 text-slate-500 dark:text-slate-400">A pending request becomes a WFH workday only after approval.</p>
                            @endif
                        </div>
                        @foreach ($dayRequests[$date->toDateString()] as $wfhRequest)
                            <div class="schedule-request-detail mt-5 space-y-3 border-t border-slate-200 pt-5 dark:border-slate-700">
                                <span class="schedule-status" data-status="{{ $wfhRequest->status }}">{{ $requestStatuses[$wfhRequest->status] ?? ucfirst($wfhRequest->status) }}</span>
                                @if ($wfhRequest->status !== 'approved')<div><p class="text-xs font-semibold">Requested hours only</p><p class="mt-1 text-sm">{{ Carbon::parse($wfhRequest->start_time)->format('g:i A') }} – {{ Carbon::parse($wfhRequest->end_time)->format('g:i A') }}</p></div>@endif
                                <div><p class="text-xs font-semibold">Request reason</p><p class="mt-1 whitespace-pre-wrap break-words text-sm text-slate-500 dark:text-slate-400">{{ $wfhRequest->reason }}</p></div>
                                @if ($wfhRequest->remarks)<div><p class="text-xs font-semibold">Supervisor’s feedback</p><p class="mt-1 whitespace-pre-wrap break-words text-sm text-slate-500 dark:text-slate-400">{{ $wfhRequest->remarks }}</p></div>@endif
                                <a href="{{ route('wfh.requests.show', $wfhRequest) }}" class="dashboard-link inline-block text-xs">View request details →</a>
                            </div>
                        @endforeach
                        @if ($dayRequests[$date->toDateString()]->isEmpty() && ! $plan['holiday'])<a href="{{ route('wfh.requests.create', ['date' => $date->toDateString()]) }}" class="dashboard-action dashboard-action-outline mt-5 w-full">Request WFH for this day</a>@endif
                    </section>
                @endforeach
            </aside>
        </div>
    </div>
</x-dashboard-layout>
