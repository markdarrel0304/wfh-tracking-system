<x-dashboard-layout title="Accomplishment Reports">
    @php
        $reportDate = $editingReport?->date->toDateString() ?? old('date', $selectedDate->toDateString());
        $historyStatuses = ['draft' => 'Draft', 'submitted' => 'Waiting for review', 'revision' => 'Needs changes', 'reviewed' => 'Reviewed'];
    @endphp

    <div class="accomplishment-workspace report-upload-workspace space-y-6 pb-8" x-data="accomplishmentComposer({{ Illuminate\Support\Js::from(['date' => $reportDate]) }})">
        <header class="space-y-2">
            <p class="dashboard-eyebrow">Your work, made visible</p>
            <h1 class="dashboard-title">Accomplishment reports</h1>
            <p class="dashboard-description">Upload your completed report and send it to your supervisor.</p>
        </header>

        @if (session('report_success'))
            <div role="status" class="report-success flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                <span class="report-success-check" aria-hidden="true">✓</span>
                <div><p class="font-semibold">Your report was saved successfully.</p><p class="mt-1">{{ session('report_success') }}</p></div>
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-200">
                <p class="font-semibold">Your report has not been submitted.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                <p class="mt-2">Choose your report file again after correcting the issue.</p>
            </div>
        @endif

        <ol x-cloak class="report-upload-steps" aria-label="Submission steps">
            @foreach (['Choose date', 'Upload report', 'Submit'] as $label)
                <li :class="{ 'is-current': step === {{ $loop->iteration }}, 'is-complete': step > {{ $loop->iteration }} }" :aria-current="step === {{ $loop->iteration }} ? 'step' : null">
                    <span class="report-step-number" x-text="step > {{ $loop->iteration }} ? '✓' : '{{ $loop->iteration }}'">{{ $loop->iteration }}</span><span>{{ $label }}</span>
                </li>
            @endforeach
        </ol>

        <section class="report-upload-panel" aria-labelledby="report-form-title">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 id="report-form-title" class="text-lg font-semibold">{{ $editingReport ? 'Upload a revised report' : 'Submit a report' }}</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">One file. A few clicks. You’re done.</p></div>
                @if ($editingReport)<a href="{{ route('accomplishments.reports') }}" class="dashboard-link" x-show="!busy">Cancel editing</a>@endif
            </div>
            @if ($editingReport?->revision_requested_at)
                <div class="report-revision-note mt-5" role="note"><p class="font-semibold">Needs changes</p><p class="mt-2 whitespace-pre-wrap break-words">{{ $editingReport->review_note }}</p><p class="mt-2 text-xs">Upload the corrected report below. Your earlier files stay in the report history.</p></div>
            @endif

            <form method="POST" action="{{ route('accomplishments.reports.store') }}" enctype="multipart/form-data" class="mt-5 space-y-5" @submit="prepareSubmission($event)" :aria-busy="busy">
                @csrf
                @if ($editingReport)<input type="hidden" name="accomplishment_report_id" value="{{ $editingReport->id }}">@endif
                <fieldset :disabled="busy" class="min-w-0 space-y-5">
                    <legend class="sr-only">Report date and document</legend>
                    <div class="max-w-xs">
                        @if ($editingReport)
                            <label for="report-date" class="block text-sm font-semibold">Report date</label>
                            <input id="report-date" type="text" value="{{ $editingReport->date->format('M j, Y') }}" readonly class="mt-2 w-full rounded-lg border-slate-300 text-sm dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            <input type="hidden" name="date" value="{{ $reportDate }}">
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Revisions keep the original report date.</p>
                        @else
                            <label for="date-trigger-date" class="block text-sm font-semibold">Report date</label>
                            <x-workspace-date-picker name="date" :value="$reportDate" title="Choose report date" :years="range(today()->year - 10, today()->year + 10)" x-model="date" class="mt-2" />
                        @endif
                    </div>
                    <div>
                        <label for="attachments" class="block text-sm font-semibold">Your accomplishment report</label>
                        <div class="report-upload-dropzone mt-3" :class="{ 'is-dragging': isDragging, 'has-file': files.length }" @dragenter.prevent="dragEnter()" @dragover.prevent @dragleave.prevent="dragLeave()" @drop.prevent="dropFiles($event)">
                            <span class="report-upload-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L7 9m5-5 5 5M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3"/></svg></span>
                            <p class="mt-3 font-semibold" x-text="isDragging ? 'Drop to select your report' : (files.length ? 'Report selected' : 'Drop your report here')">Upload your completed report</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">or choose a file from your device</p>
                            <button x-cloak type="button" @click="$refs.attachments.click()" class="dashboard-action dashboard-action-outline mt-4" x-text="files.length ? 'Choose a different file' : 'Browse Files'">Browse Files</button>
                            <input id="attachments" x-ref="attachments" type="file" name="attachments[]" accept=".pdf,.doc,.docx" required :required="files.length === 0" @change="addFiles($event.target.files)" :class="{ 'sr-only': true }" class="report-upload-input mt-4 block w-full text-sm" aria-describedby="report-file-help">
                            <p id="report-file-help" class="mt-3 text-xs text-slate-500 dark:text-slate-400">PDF or Word document · one file · up to 10 MB</p>
                        </div>
                        <div x-cloak x-show="files.length" x-transition.opacity.duration.180ms class="mt-3" aria-live="polite">
                            <template x-for="file in files" :key="file.name + file.size">
                                <div class="report-selected-file"><span class="report-file-symbol" aria-hidden="true">✓</span><div class="min-w-0 flex-1"><p class="break-words text-sm font-semibold" x-text="file.name"></p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400"><span x-text="fileSize(file.size)"></span> · Ready to submit</p></div><button type="button" @click="removeFile()" :disabled="busy" class="dashboard-link shrink-0" :aria-label="'Remove ' + file.name">Remove</button></div>
                            </template>
                        </div>
                    </div>
                </fieldset>

                <p x-cloak x-show="error" x-ref="error" tabindex="-1" x-text="error" role="alert" class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-200"></p>
                <div x-cloak x-show="busy" x-transition.opacity class="space-y-2" role="status" aria-live="polite">
                    <div class="flex justify-between gap-3 text-xs"><span x-text="processing ? 'Finishing submission…' : 'Uploading your report…'"></span><span x-show="progressKnown" x-text="progress + '%'"></span></div>
                    <progress class="accomplishment-progress" :value="progressKnown ? progress : null" max="100" aria-label="Report upload progress"></progress>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Keep this page open until your report is saved.</p>
                </div>
                <div class="report-upload-footer"><p class="text-xs text-slate-500 dark:text-slate-400">Sent to your supervisor for review.</p><button type="submit" :disabled="!ready" class="dashboard-action report-submit"><span x-text="busy ? (processing ? 'Saving report…' : 'Uploading…') : '{{ $editingReport ? 'Submit Revised Report' : 'Submit Report' }}'">{{ $editingReport ? 'Submit Revised Report' : 'Submit Report' }}</span><span class="report-submit-arrow" x-show="!busy" aria-hidden="true">↗</span><span x-cloak x-show="busy" class="report-busy-spinner" aria-hidden="true"></span></button></div>
            </form>
        </section>

        <section id="history" class="space-y-4" aria-labelledby="report-history-heading">
            <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 id="report-history-heading" class="text-lg font-semibold">My reports</h2><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ request()->filled('date') ? 'Reports for '.$selectedDate->format('F j, Y') : 'Most recent first' }}</p></div>@if (request()->filled('date'))<a href="{{ route('accomplishments.reports') }}#history" class="dashboard-link">View all dates →</a>@endif</div>
            <div class="report-history-panel">
                @forelse ($dayReports as $report)
                    @php($status = $report->submitted_at === null ? 'draft' : ($report->revision_requested_at ? 'revision' : ($report->status === 'reviewed' ? 'reviewed' : 'submitted')))
                    <article class="report-history-row">
                        <div class="flex flex-wrap items-start justify-between gap-3"><div class="min-w-0"><h3 class="text-sm font-semibold">{{ $report->date->format('F j, Y') }}</h3><p class="mt-1 break-words text-xs text-slate-500 dark:text-slate-400">{{ $report->title ?? $report->dailyTask?->title ?? 'Accomplishment report' }}</p></div><span class="accomplishment-history-status" data-status="{{ $status }}">{{ $historyStatuses[$status] }}</span></div>
                        @if ($status === 'revision')<div class="report-revision-note mt-4 text-sm"><p class="font-semibold">Supervisor’s note</p><p class="mt-1 whitespace-pre-wrap break-words">{{ $report->review_note }}</p><a href="{{ route('accomplishments.reports', ['date' => $report->date->toDateString(), 'edit' => $report->id]) }}" class="dashboard-action dashboard-action-outline mt-3">Upload Revised Report</a></div>@endif
                        @if ($report->outputAttachments->isNotEmpty())
                            <ul class="mt-4 space-y-2" aria-label="Report documents">
                                @foreach ($report->outputAttachments->sortByDesc('id') as $attachment)
                                    <li class="report-document-link"><div class="min-w-0"><a href="{{ route('accomplishments.attachments.download', $attachment) }}" class="dashboard-link break-words">{{ $attachment->file_name }}</a><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $loop->first ? 'Latest file' : 'Earlier file' }} · {{ number_format($attachment->size_bytes / 1024) }} KB</p></div><a href="{{ route('accomplishments.attachments.download', $attachment) }}" aria-label="Download {{ $attachment->file_name }}" class="dashboard-link shrink-0">Download ↓</a></li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                            <details class="min-w-0 flex-1 text-xs"><summary class="cursor-pointer font-semibold text-slate-500 dark:text-slate-400">Report details</summary><div class="mt-3 space-y-2 text-sm"><p class="whitespace-pre-wrap break-words">{{ $report->summary }}</p>@if ($report->blockers)<p class="break-words"><strong>Blockers:</strong> {{ $report->blockers }}</p>@endif @if ($report->next_steps)<p class="break-words"><strong>Next steps:</strong> {{ $report->next_steps }}</p>@endif @if ($report->review_note && $status !== 'revision')<p class="break-words"><strong>Supervisor’s note:</strong> {{ $report->review_note }}</p>@endif</div></details>
                            @if ($status !== 'revision')<a href="{{ route('accomplishments.reports', ['date' => $report->date->toDateString(), 'edit' => $report->id]) }}" class="dashboard-link text-xs">{{ $status === 'draft' ? 'Complete draft →' : 'Upload a revised report →' }}</a>@endif
                        </div>
                    </article>
                @empty
                    <div class="p-8 text-center"><span class="report-upload-symbol mx-auto" aria-hidden="true">↑</span><h3 class="mt-3 font-semibold">Your first report starts here.</h3><p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Choose a date and upload your completed report above.</p></div>
                @endforelse
            </div>
            {{ $dayReports->links() }}
        </section>
    </div>
</x-dashboard-layout>
