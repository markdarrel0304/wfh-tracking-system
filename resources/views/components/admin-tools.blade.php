@props(['mode' => 'sidebar'])

@php
    $toolGroups = [
        'People' => [
            'description' => 'Employee information and organization',
            'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87M16 3a4 4 0 0 1 0 8M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
            'tools' => [
                ['label' => 'Employee profiles', 'route' => 'employees.index', 'patterns' => ['employees.*'], 'description' => 'View, edit, and deactivate employee records.'],
                ['label' => 'Departments', 'route' => 'admin.departments', 'patterns' => ['admin.departments*'], 'description' => 'Manage departments and employee assignments.'],
            ],
        ],
        'Approvals' => [
            'description' => 'Requests waiting for a decision',
            'icon' => 'm9 12 2 2 4-4M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            'tools' => [
                ['label' => 'WFH requests', 'route' => 'wfh.approval', 'patterns' => ['wfh.approval*', 'approvals.wfh-requests'], 'description' => 'Review requested workdays and working hours.'],
                ['label' => 'Attendance corrections', 'route' => 'approvals.attendance-corrections', 'patterns' => ['approvals.attendance-corrections*'], 'description' => 'Review changes to clock-in and clock-out records.'],
                ['label' => 'Accomplishment reports', 'route' => 'approvals.accomplishment-reports', 'patterns' => ['approvals.accomplishment-reports*'], 'description' => 'Review uploaded reports and request revisions.'],
            ],
        ],
        'Reports' => [
            'description' => 'History, summaries, and exports',
            'icon' => 'M3 3v18h18M7 14v3m5-7v7m5-12v12',
            'tools' => [
                ['label' => 'Attendance', 'route' => 'reports.attendance', 'patterns' => ['reports.attendance*'], 'description' => 'Review employee attendance and paid work time.'],
                ['label' => 'WFH', 'route' => 'reports.wfh', 'patterns' => ['reports.wfh*'], 'description' => 'Review WFH history and export request records.'],
                ['label' => 'Accomplishments', 'route' => 'reports.accomplishments', 'patterns' => ['reports.accomplishments*'], 'description' => 'Browse submitted work and report documents.'],
            ],
        ],
        'System' => [
            'description' => 'Account access and system settings',
            'icon' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM12 3v2m0 14v2M3 12h2m14 0h2M5.64 5.64l1.42 1.42m9.88 9.88 1.42 1.42M5.64 18.36l1.42-1.42m9.88-9.88 1.42-1.42',
            'tools' => [
                ['label' => 'User accounts', 'route' => 'admin.users', 'patterns' => ['admin.users*'], 'description' => 'Create accounts, manage sign-in, and reset passwords.'],
                ['label' => 'Roles & permissions', 'route' => 'admin.roles', 'patterns' => ['admin.roles*'], 'description' => 'Review access levels and role assignments.'],
                ['label' => 'Holidays', 'route' => 'admin.holidays', 'patterns' => ['admin.holidays*'], 'description' => 'Maintain company holidays and recurring dates.'],
                ['label' => 'Audit logs', 'route' => 'audit-logs.index', 'patterns' => ['audit-logs.*'], 'description' => 'Trace account changes and administrative actions.'],
            ],
        ],
    ];
    $activeGroup = collect($toolGroups)->keys()->first(fn ($name) => collect($toolGroups[$name]['tools'])->contains(fn ($tool) => request()->routeIs(...$tool['patterns'])));
@endphp

@if ($mode === 'sidebar')
    <p class="admin-sidebar-eyebrow">Admin workspace</p>
    <a href="{{ route('dashboard') }}" @class(['admin-overview-link', 'bg-blue-600' => request()->routeIs('dashboard')]) @if (request()->routeIs('dashboard')) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z"/></svg><span>Dashboard</span></a>
    @foreach ($toolGroups as $name => $group)
        <details name="admin-tools-navigation" class="workspace-nav-group admin-nav-group" @if ($activeGroup === $name) open @endif>
            <summary><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $group['icon'] }}"/></svg><span>{{ $name }}</span><span class="nav-chevron" aria-hidden="true">⌄</span></summary>
            <ul>@foreach ($group['tools'] as $tool)<li><a href="{{ route($tool['route']) }}" @class(['bg-blue-600' => request()->routeIs(...$tool['patterns'])]) @if (request()->routeIs(...$tool['patterns'])) aria-current="page" @endif>{{ $tool['label'] }}</a></li>@endforeach</ul>
        </details>
    @endforeach
@elseif ($mode === 'section' && $activeGroup)
    <div class="admin-section-navigation"><p>{{ $activeGroup }} <span aria-hidden="true">/</span> <span>{{ collect($toolGroups[$activeGroup]['tools'])->first(fn ($tool) => request()->routeIs(...$tool['patterns']))['label'] }}</span></p><nav aria-label="{{ $activeGroup }} tools">@foreach ($toolGroups[$activeGroup]['tools'] as $tool)<a href="{{ route($tool['route']) }}" @if (request()->routeIs(...$tool['patterns'])) aria-current="page" @endif>{{ $tool['label'] }}</a>@endforeach</nav></div>
@elseif ($mode === 'directory')
    <section class="admin-tools-directory" aria-labelledby="admin-tools-heading"><div><h2 id="admin-tools-heading" class="dashboard-section-title">Admin tools</h2><p class="dashboard-description">Choose a task. Related tools stay together throughout your workspace.</p></div><div class="admin-tool-groups">
        @foreach ($toolGroups as $name => $group)
            <section class="admin-tool-category"><div class="admin-tool-category-heading"><span class="admin-tool-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $group['icon'] }}"/></svg></span><div><h3>{{ $name }}</h3><p>{{ $group['description'] }}</p></div></div><ul>@foreach ($group['tools'] as $tool)<li><a href="{{ route($tool['route']) }}"><span><strong>{{ $tool['label'] }}</strong><small>{{ $tool['description'] }}</small></span><span aria-hidden="true">↗</span></a></li>@endforeach</ul></section>
        @endforeach
    </div></section>
@endif
