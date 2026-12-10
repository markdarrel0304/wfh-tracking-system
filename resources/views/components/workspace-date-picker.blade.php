@props(['name', 'value' => '', 'title' => 'Choose a date', 'required' => false, 'years' => [], 'minDate' => '', 'maxDate' => '', 'viewDate' => ''])
@php
    $initialValue = is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) ? substr($value, 0, 10) : '';
    $calendarConfig = ['value' => $initialValue, 'today' => today()->toDateString(), 'years' => array_values($years), 'minDate' => $minDate, 'maxDate' => $maxDate, 'viewDate' => $viewDate];
    $calendarMonths = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];
@endphp
<div {{ $attributes->merge(['class' => 'workspace-date-field']) }} x-data="workspaceDatePicker({{ Illuminate\Support\Js::from($calendarConfig) }})" x-modelable="selectedDate" @keydown.escape.stop.prevent="close()" @workspace-datepicker-close.window="close(false)" @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) close(false)">
    <button id="date-trigger-{{ $name }}" x-ref="trigger" type="button" class="workspace-date-trigger" @click="toggle()" :aria-expanded="isOpen" aria-haspopup="dialog" aria-controls="calendar-{{ $name }}" aria-label="{{ $title }}">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8 3v4m8-4v4M4 10h16M5 5h14a1 1 0 0 1 1 1v14H4V6a1 1 0 0 1 1-1m3 9h2m4 0h2m-8 3h2"/></svg>
        <span class="min-w-0 flex-1 truncate text-left" :class="{ 'is-placeholder': !selectedDate }" x-text="selectedLabel || 'Select a date'">{{ $initialValue ?: 'Select a date' }}</span>
        <span class="workspace-date-chevron" :class="{ 'is-open': isOpen }" aria-hidden="true">⌄</span>
    </button>
    <input x-ref="value" class="hidden-date-input" type="hidden" name="{{ $name }}" value="{{ $initialValue }}" :value="selectedDate">
    <div id="calendar-{{ $name }}" x-ref="panel" x-cloak x-show="isOpen" @click.outside="close(false)" class="workspace-datepicker-popover" :class="{ 'opens-above': opensAbove, 'aligns-right': alignsRight }" role="dialog" aria-label="{{ $title }}" x-transition.opacity.duration.150ms>
        <div class="workspace-datepicker-heading"><p>{{ $title }}</p><strong x-text="selectedLabel || 'Choose your day'"></strong></div>
        <div class="workspace-datepicker-navigation">
            <button type="button" @click="moveMonth(-1)" :disabled="!canMoveMonth(-1)" aria-label="Previous month">‹</button>
            <select x-model.number="month" aria-label="Calendar month">@foreach ($calendarMonths as $number => $label)<option value="{{ $number }}">{{ $label }}</option>@endforeach</select>
            <select x-model.number="year" aria-label="Calendar year"><template x-for="option in yearOptions" :key="option"><option :value="option" :selected="option === Number(year)" x-text="option"></option></template></select>
            <button type="button" @click="moveMonth(1)" :disabled="!canMoveMonth(1)" aria-label="Next month">›</button>
        </div>
        <div class="workspace-datepicker-weekdays" aria-hidden="true">@foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $day)<span>{{ $day }}</span>@endforeach</div>
        <div class="workspace-datepicker-days" role="group" :aria-label="monthLabel">
            <template x-for="day in days" :key="day.date"><button type="button" :data-date="day.date" :aria-label="dateLabel(day.date) + (day.isToday ? ', today' : '')" :aria-pressed="day.isSelected" :tabindex="focusedDate === day.date ? 0 : -1" :disabled="day.isDisabled" :class="{ 'is-outside': !day.isCurrentMonth, 'is-today': day.isToday, 'is-selected': day.isSelected }" @click="select(day.date)" @keydown="handleDayKey($event, day.date)"><span x-text="day.day"></span><i x-show="day.isToday" aria-hidden="true"></i></button></template>
        </div>
        <div class="workspace-datepicker-footer"><div class="flex gap-4"><button type="button" x-show="canSelect(today)" @click="select(today)">Today</button><button type="button" @click="clear()">Clear</button></div><button type="button" @click="close()">Done</button></div>
    </div>
</div>
