@props(['name', 'selectedDate' => '', 'title' => 'Choose a date', 'required' => false, 'years' => [], 'year' => null, 'month' => null])
<x-workspace-date-picker :name="$name" :value="$selectedDate ?? ''" :title="$title" :required="$required" :years="$years" :view-date="$year && $month ? sprintf('%04d-%02d-01', $year, $month) : ''" class="wfh-date-picker" />
