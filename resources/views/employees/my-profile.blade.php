@php
    use Carbon\Carbon;

    $initials = strtoupper(mb_substr($employee->first_name, 0, 1).mb_substr($employee->last_name, 0, 1));
    $weekStart = today()->startOfWeek(Carbon::MONDAY);
    $weekDays = collect(range(0, 6))->map(fn ($offset) => $weekStart->copy()->addDays($offset));
    $personalFields = [
        'first_name' => ['label' => 'First name', 'autocomplete' => 'given-name', 'required' => true],
        'last_name' => ['label' => 'Last name', 'autocomplete' => 'family-name', 'required' => true],
        'middle_name' => ['label' => 'Middle name', 'autocomplete' => 'additional-name'],
        'date_of_birth' => ['label' => 'Date of birth', 'type' => 'date', 'autocomplete' => 'bday'],
        'gender' => ['label' => 'Gender', 'options' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other']],
        'nationality' => ['label' => 'Nationality', 'max' => 100],
        'marital_status' => ['label' => 'Marital status', 'options' => ['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed']],
        'phone' => ['label' => 'Phone number', 'type' => 'tel', 'autocomplete' => 'tel', 'max' => 20],
        'address' => ['label' => 'Home address', 'autocomplete' => 'street-address', 'wide' => true],
    ];
    $emergencyFields = [
        'emergency_contact_name' => ['label' => 'Contact name'],
        'emergency_contact_relationship' => ['label' => 'Relationship', 'max' => 100],
        'emergency_contact_phone' => ['label' => 'Contact phone', 'type' => 'tel', 'max' => 20],
    ];
    $savedValues = collect(array_keys([...$personalFields, ...$emergencyFields]))->mapWithKeys(fn ($name) => [$name => $name === 'date_of_birth' ? ($employee->date_of_birth?->toDateString() ?? '') : ($employee->{$name} ?? '')])->all();
    $values = collect($savedValues)->mapWithKeys(function ($saved, $name) { $value = old($name, $saved); return [$name => is_string($value) ? $value : '']; })->all();
    $passwordFields = ['current_password' => 'Current password', 'password' => 'New password', 'password_confirmation' => 'Confirm new password'];
    $activeTab = session('password_success') || collect(array_keys($passwordFields))->contains(fn ($name) => $errors->has($name)) ? 'security' : (collect(array_keys($emergencyFields))->contains(fn ($name) => $errors->has($name)) ? 'emergency' : 'personal');
    $profileConfig = ['values' => $values, 'savedValues' => $savedValues, 'activeTab' => $activeTab];
    $tabs = ['personal' => 'Personal details', 'emergency' => 'Emergency contact', 'work' => 'Work & schedule', 'security' => 'Security'];
@endphp

<x-dashboard-layout title="My Profile">
    <div class="profile-workspace space-y-6 pb-8" x-data="profileEditor({{ Illuminate\Support\Js::from($profileConfig) }})">
        <header class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-200 pb-6">
            <div><p class="dashboard-eyebrow">Your account</p><h1 class="dashboard-title">My profile</h1><p class="dashboard-description">A little about you. Keep your details current and your account secure.</p></div>
            <span x-cloak class="profile-save-state" :class="{ 'has-changes': isDirty }" x-text="isDirty ? '● Unsaved profile changes' : '✓ Profile up to date'" role="status"></span>
        </header>

        @if (session('profile_success'))<p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('profile_success') }}</p>@endif
        @if (session('password_success'))<p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('password_success') }}</p>@endif
        @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"><p class="font-semibold">Your changes have not been saved.</p><ul class="mt-2 list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@error('photo')<p class="mt-2">Choose your photo again after correcting the issue.</p>@enderror</div>@endif

        <div class="profile-layout">
            <aside class="profile-identity rounded-2xl border border-slate-200 bg-white p-6">
                <button type="button" class="profile-avatar profile-photo-trigger" @click="setTab('personal'); $refs.photo.click()" :disabled="busy" aria-label="Change profile photo" aria-describedby="profile-photo-help">
                    <img x-cloak x-show="previewUrl" :src="previewUrl || null" alt="Selected profile photo preview" class="h-full w-full object-cover">
                    <span x-show="!previewUrl" class="flex h-full w-full items-center justify-center">
                        @if ($employee->photo)<img src="{{ asset('storage/'.$employee->photo) }}" alt="{{ $employee->first_name }} {{ $employee->last_name }}" class="h-full w-full object-cover">@else{{ $initials }}@endif
                    </span>
                    <span class="profile-photo-overlay" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h3l2-3h6l2 3h3a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="4"/></svg>
                        <span>Change photo</span>
                    </span>
                </button>
                <input x-ref="photo" id="profilePhotoInput" type="file" name="photo" form="employee-profile-form" accept="image/jpeg,image/png" aria-label="Choose profile photo" aria-describedby="profile-photo-help" class="sr-only" tabindex="-1" :disabled="busy" @change="choosePhoto($event)">
                <p id="profile-photo-help" class="mt-3 text-xs text-slate-500">Click your photo to change it.<br>JPG or PNG · up to 2 MB</p>
                <div x-cloak x-show="photoName" class="mt-3 space-y-2" aria-live="polite"><p class="break-words text-xs text-slate-500" x-text="photoName"></p><p class="text-xs text-slate-500">Photo preview · save to apply</p><button type="button" @click="clearPhoto()" :disabled="busy" class="dashboard-link text-xs">Cancel selection</button></div>
                <p x-cloak x-show="photoError" x-text="photoError" role="alert" class="mt-3 text-xs text-rose-700 dark:text-rose-300"></p>
                <h2 class="mt-5 break-words text-xl font-semibold text-slate-900">{{ $employee->first_name }} {{ $employee->last_name }}</h2>
                <p class="mt-2 break-all text-sm text-slate-500">{{ $employee->user->email }}</p>
                <div class="mt-4 flex flex-wrap justify-center gap-2"><span class="dashboard-status bg-emerald-50 text-emerald-800">{{ ucfirst(auth()->user()->role) }}</span><span class="dashboard-status bg-slate-100 text-slate-600">{{ ucfirst($employee->status) }}</span></div>
                <dl class="profile-identity-details mt-6 space-y-4 border-t border-slate-200 pt-5 text-sm">
                    <div><dt>Employee ID</dt><dd>{{ $employee->employee_number ?? 'Not assigned' }}</dd></div>
                    <div><dt>Department</dt><dd>{{ $employee->department?->name ?? 'Not assigned' }}</dd></div>
                    <div><dt>Position</dt><dd>{{ $employee->position ?? 'Not assigned' }}</dd></div>
                </dl>
                <p class="mt-6 text-xs leading-6 text-slate-500">Employment details and your email are managed by your administrator.</p>
            </aside>

            <div class="min-w-0">
                <nav x-cloak class="profile-tabs" role="tablist" aria-label="Profile sections">
                    @foreach ($tabs as $key => $label)
                        <button id="profile-tab-{{ $key }}" type="button" role="tab" aria-controls="profile-panel-{{ $key }}" :aria-selected="activeTab === '{{ $key }}'" :tabindex="activeTab === '{{ $key }}' ? 0 : -1" :class="{ 'is-active': activeTab === '{{ $key }}' }" @click="setTab('{{ $key }}')" @keydown="handleTabKey($event, {{ $loop->index }})">{{ $label }}</button>
                    @endforeach
                </nav>

                <form id="employee-profile-form" method="POST" action="{{ route('my-profile.update') }}" enctype="multipart/form-data" x-show="activeTab === 'personal' || activeTab === 'emergency'" :novalidate="true" @submit="beforeSave($event)" class="profile-card rounded-2xl border border-slate-200 bg-white">
                    @csrf
                    @method('PATCH')
                    @foreach (['personal' => $personalFields, 'emergency' => $emergencyFields] as $pane => $fields)
                        <section id="profile-panel-{{ $pane }}" data-profile-pane="{{ $pane }}" x-show="activeTab === '{{ $pane }}'" role="tabpanel" aria-labelledby="profile-tab-{{ $pane }}" tabindex="0" class="profile-panel p-5 sm:p-7">
                            <div class="border-b border-slate-200 pb-5"><p class="dashboard-eyebrow">{{ $pane === 'personal' ? 'About you' : 'Someone you trust' }}</p><h2 class="mt-2 text-xl font-semibold text-slate-900">{{ $tabs[$pane] }}</h2><p class="mt-2 text-sm leading-6 text-slate-500">{{ $pane === 'personal' ? 'Update your personal information and how your team can reach you.' : 'Who should your team contact in an emergency? These details are optional.' }}</p></div>
                            <div class="profile-field-grid mt-6">
                                @foreach ($fields as $name => $field)
                                    <div @class(['profile-field-wide' => $field['wide'] ?? false])>
                                        <label for="{{ ($field['type'] ?? '') === 'date' ? 'date-trigger-'.$name : $name }}" class="mb-2 block text-sm font-semibold text-slate-700">{{ $field['label'] }} @if ($field['required'] ?? false)<span class="text-rose-600">*</span>@endif</label>
                                        @if (isset($field['options']))
                                            <select id="{{ $name }}" name="{{ $name }}" x-model="values.{{ $name }}" class="profile-input"><option value="">Prefer not to say</option>@foreach ($field['options'] as $value => $label)<option value="{{ $value }}" @selected($values[$name] === $value)>{{ $label }}</option>@endforeach</select>
                                        @elseif (($field['type'] ?? '') === 'date')
                                            <x-workspace-date-picker :name="$name" :value="$values[$name]" title="Choose your date of birth" :years="range(today()->year, today()->year - 100)" :min-date="today()->copy()->subYears(100)->startOfYear()->toDateString()" :max-date="today()->subDay()->toDateString()" x-model="values.date_of_birth" class="profile-date-field" />
                                        @else
                                            <input id="{{ $name }}" name="{{ $name }}" type="{{ $field['type'] ?? 'text' }}" x-model="values.{{ $name }}" value="{{ $values[$name] }}" autocomplete="{{ $field['autocomplete'] ?? 'off' }}" @required($field['required'] ?? false) @if (($field['type'] ?? '') === 'date') max="{{ today()->subDay()->toDateString() }}" @else maxlength="{{ $field['max'] ?? 255 }}" @endif class="profile-input">
                                        @endif
                                        @error($name)<p class="mt-2 text-xs text-rose-700">{{ $message }}</p>@enderror
                                    </div>
                                @endforeach
                                @if ($pane === 'personal')<div class="profile-field-wide"><label for="profile-email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label><input id="profile-email" type="email" value="{{ $employee->user->email }}" readonly class="profile-input bg-slate-50 text-slate-500"><p class="mt-2 text-xs text-slate-500">Contact your administrator to change your email address.</p></div>@endif
                            </div>
                        </section>
                    @endforeach
                    <div class="profile-save-bar flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 p-5 sm:px-7">
                        <p class="text-xs text-slate-500" x-text="isDirty ? 'Your edits are ready to save.' : 'Changes are saved only when you choose Save changes.'">Changes are saved only when you choose Save changes.</p>
                        <div class="flex flex-wrap gap-3"><button x-cloak x-show="isDirty" type="button" @click="resetChanges()" :disabled="busy" class="dashboard-action dashboard-action-outline">Reset changes</button><button type="submit" :disabled="busy" class="dashboard-action" x-text="busy ? 'Saving…' : 'Save changes'">Save changes</button></div>
                    </div>
                </form>

                <section id="profile-panel-work" x-show="activeTab === 'work'" role="tabpanel" aria-labelledby="profile-tab-work" tabindex="0" class="profile-panel space-y-5">
                    <div class="profile-card rounded-2xl border border-slate-200 bg-white p-5 sm:p-7"><p class="dashboard-eyebrow">Your workplace</p><h2 class="mt-2 text-xl font-semibold text-slate-900">Employment details</h2><p class="mt-2 text-sm text-slate-500">Contact your administrator if these details need updating.</p>
                        <dl class="profile-work-details mt-6 grid gap-5 sm:grid-cols-2">@foreach (['Department' => $employee->department?->name, 'Position' => $employee->position, 'Employee ID' => $employee->employee_number, 'Role' => ucfirst(auth()->user()->role), 'Date hired' => $employee->date_hired?->format('F j, Y'), 'Employment status' => ucfirst($employee->status)] as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value ?: 'Not assigned' }}</dd></div>@endforeach</dl>
                    </div>
                    @php
                        $weekCalendarConfig = ['today' => today()->toDateString(), 'days' => $weekDays->map(fn ($day) => ['date' => $day->toDateString()])->all()];
                        $approvedDaysThisWeek = $weekDays->filter(fn ($day) => $approvedWfhRequests->contains(fn ($request) => $day->betweenIncluded($request->date_from, $request->date_to)))->count();
                    @endphp
                    <div class="profile-card profile-week-calendar rounded-2xl border border-slate-200 bg-white p-5 sm:p-7" x-data="profileWeekCalendar({{ Illuminate\Support\Js::from($weekCalendarConfig) }})">
                        <div class="profile-calendar-heading"><div><p class="dashboard-eyebrow">Your week at a glance</p><h2 class="mt-2 text-xl font-semibold text-slate-900">{{ $weekStart->format('M j') }} – {{ $weekStart->copy()->addDays(6)->format('M j, Y') }}</h2><p class="mt-2 text-xs text-slate-500">Select a day to explore its WFH schedule.</p></div><button type="button" @click="selectDay('{{ today()->toDateString() }}')" class="dashboard-action dashboard-action-outline">Today</button></div>
                        <div class="profile-week mt-5" role="group" aria-label="This week's WFH days">
                            @foreach ($weekDays as $day)
                                @php($wfhForDay = $approvedWfhRequests->first(fn ($request) => $day->betweenIncluded($request->date_from, $request->date_to)))
                                <button type="button" data-week-date="{{ $day->toDateString() }}" @click="selectDay('{{ $day->toDateString() }}')" @keydown="handleKey($event, {{ $loop->index }})" :aria-pressed="selectedDate === '{{ $day->toDateString() }}'" :tabindex="selectedDate === '{{ $day->toDateString() }}' ? 0 : -1" @class(['is-today' => $day->isToday(), 'has-wfh' => $wfhForDay]) :class="{ 'is-selected': selectedDate === '{{ $day->toDateString() }}' }" aria-label="{{ $day->format('l, F j') }}{{ $wfhForDay ? ', approved WFH' : '' }}{{ $day->isToday() ? ', today' : '' }}"><span>{{ $day->format('D') }}</span><strong>{{ $day->format('d') }}</strong><small>{{ $wfhForDay ? 'WFH' : ($day->isToday() ? 'Today' : '—') }}</small></button>
                            @endforeach
                        </div>
                        <div class="profile-calendar-legend mt-4"><span><i></i> Approved WFH</span><span>{{ $approvedDaysThisWeek }} WFH day(s) this week</span></div>
                        @foreach ($weekDays as $day)
                            @php($wfhForDay = $approvedWfhRequests->first(fn ($request) => $day->betweenIncluded($request->date_from, $request->date_to)))
                            <div x-show="selectedDate === '{{ $day->toDateString() }}'" class="profile-calendar-detail mt-5">
                                <div class="flex flex-wrap items-center justify-between gap-3"><p class="text-sm font-semibold">{{ $day->format('l, F j') }}</p><span class="dashboard-status">{{ $wfhForDay ? 'Approved WFH' : 'No WFH scheduled' }}</span></div>
                                @if ($wfhForDay)<p class="mt-3 text-lg font-semibold">{{ Carbon::parse($wfhForDay->start_time)->format('g:i A') }} – {{ Carbon::parse($wfhForDay->end_time)->format('g:i A') }}</p><p class="mt-2 text-xs leading-6">Work From Home · Stay reachable throughout your scheduled hours.</p>@else<p class="mt-3 text-sm leading-6">{{ $day->isToday() ? 'No approved WFH request for today.' : 'No approved WFH request for this day.' }}</p>@endif
                                <a href="{{ route('my-work-schedule', ['date' => $day->toDateString()]) }}" class="dashboard-link mt-4 inline-block">Open this day in My Schedule →</a>
                            </div>
                        @endforeach
                        <a href="{{ route('my-work-schedule') }}" class="dashboard-link mt-5 inline-block">View full schedule →</a>
                    </div>
                </section>

                <section id="profile-panel-security" x-show="activeTab === 'security'" role="tabpanel" aria-labelledby="profile-tab-security" tabindex="0" class="profile-panel profile-card rounded-2xl border border-slate-200 bg-white">
                    <div id="change-password" class="border-b border-slate-200 p-5 sm:px-7"><p class="dashboard-eyebrow">Keep your account secure</p><h2 class="mt-2 text-xl font-semibold text-slate-900">Password and security</h2><p class="mt-2 text-sm leading-6 text-slate-500">Choose a unique password with at least 8 characters.</p></div>
                    <form method="POST" action="{{ route('my-profile.change-password') }}" class="p-5 sm:p-7">
                        @csrf
                        <div class="max-w-lg space-y-5">@foreach ($passwordFields as $name => $label)<div><label for="{{ $name }}" class="mb-2 block text-sm font-semibold text-slate-700">{{ $label }}</label><div class="profile-password-input"><input id="{{ $name }}" name="{{ $name }}" type="password" :type="visiblePasswords.{{ $name }} ? 'text' : 'password'" autocomplete="{{ $name === 'current_password' ? 'current-password' : 'new-password' }}" required @if ($name !== 'current_password') minlength="8" @endif class="profile-input"><button x-cloak type="button" @click="visiblePasswords.{{ $name }} = !visiblePasswords.{{ $name }}" :aria-label="(visiblePasswords.{{ $name }} ? 'Hide ' : 'Show ') + '{{ strtolower($label) }}'" :aria-pressed="visiblePasswords.{{ $name }}" x-text="visiblePasswords.{{ $name }} ? 'Hide' : 'Show'" class="dashboard-link"></button></div>@error($name)<p class="mt-2 text-xs text-rose-700">{{ $message }}</p>@enderror</div>@endforeach</div>
                        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-5"><p class="text-xs text-slate-500">Your current password is required to make this change.</p><button type="submit" class="dashboard-action">Update password</button></div>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-dashboard-layout>
