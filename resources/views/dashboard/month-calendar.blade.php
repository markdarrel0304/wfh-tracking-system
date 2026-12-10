@php
    $monthStart = today()->startOfMonth();
    $leadingDays = $monthStart->dayOfWeekIso - 1;
@endphp
        <section class="dashboard-calendar-panel" aria-label="This month’s calendar">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="dashboard-section-title">{{ $monthStart->format('F Y') }}</h2>
                @isset($calendarRequests)<a href="{{ route('my-work-schedule') }}" class="dashboard-link">Open schedule <span aria-hidden="true">→</span></a>@endisset
            </div>
            <div class="dashboard-calendar">
                <div class="dashboard-calendar-week">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                        <span>{{ $weekday }}</span>
                    @endforeach
                </div>
                <div class="dashboard-calendar-days">
                    @for ($blank = 0; $blank < $leadingDays; $blank++)
                        <span aria-hidden="true"></span>
                    @endfor
                    @for ($day = 1; $day <= $monthStart->daysInMonth; $day++)
                        @php
                            $date = $monthStart->copy()->day($day);
                            $isRemote = ($calendarRequests ?? collect())->contains(fn ($request) => $date->betweenIncluded($request->date_from, $request->date_to));
                        @endphp
                        <div class="dashboard-calendar-day {{ $date->isToday() ? 'is-today' : '' }}" aria-label="{{ $date->format('F j, Y') }}{{ $isRemote ? ', approved WFH' : '' }}" @if ($date->isToday()) aria-current="date" @endif>
                            <span>{{ $day }}</span>
                            @if ($isRemote)<i aria-hidden="true"></i>@endif
                        </div>
                    @endfor
                </div>
                <div class="mt-4 flex flex-wrap gap-5 border-b border-slate-200 pb-5 text-xs text-slate-500">
                    @isset($calendarRequests)<span class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-green-600"></span>Approved WFH</span>@endisset
                    <span class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Today</span>
                </div>
            </div>
        </section>
