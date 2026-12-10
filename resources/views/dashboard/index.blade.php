<x-dashboard-layout title="Dashboard">
    @php
        $isAdmin = auth()->user()->role === 'admin';
        $todayStatus = $todayStatus ?? 'Not Clocked In';
        $statusStyle = match ($todayStatus) {
            'Clocked In' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
            'Clocked Out' => 'bg-slate-100 text-slate-700 ring-slate-200',
            default => 'bg-amber-50 text-amber-700 ring-amber-100',
        };
    @endphp

    <div class="mx-auto max-w-7xl space-y-6 pb-6">
        <section class="dashboard-intro">
            <p class="dashboard-eyebrow">{{ $isAdmin ? 'Operations overview' : 'My workspace' }}</p>
            <div class="mt-2 flex flex-wrap items-center justify-between gap-4">
                <h2 class="dashboard-title">{{ $isAdmin ? 'Admin dashboard' : 'Overview' }}</h2>
                @if ($isAdmin)
                    <a href="{{ route('wfh.approval') }}" class="dashboard-action">Review requests <span aria-hidden="true">→</span></a>
                @endif
            </div>
            <p class="dashboard-description">{{ $isAdmin ? 'Manage attendance, work from home, and approvals in one place.' : 'Your workday, schedule, and recent activity.' }}</p>
        </section>

        @if ($isAdmin)
            @include('dashboard.admin')
        @else
            @include('dashboard.employee')
        @endif
    </div>
</x-dashboard-layout>
