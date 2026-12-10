@php
use Carbon\Carbon;
@endphp

<x-dashboard-layout title="WFH Request">
    <div class="mx-auto max-w-6xl" x-data="wfhRequestGuide({ userId: @js(auth()->id()), isFirstRequest: @js($isFirstRequest), hasErrors: @js($errors->any()) })" @keydown.escape.window="if (visible) dismiss()">
        <div class="mb-8 flex flex-col gap-4 border-b border-slate-200 pb-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-blue-600">Work from home</p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">New WFH request</h1>
                <p class="mt-2 text-sm text-slate-600">Choose your work-from-home day and submit it for approval.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="button" @click="start()" class="dashboard-action dashboard-action-outline">Request walkthrough</button>
                <a href="{{ route('wfh.my-requests') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">View my requests</a>
            </div>
        </div>

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            <section class="wfh-request-form rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                <div x-cloak x-show="visible" class="wfh-step-tabs" aria-label="Request steps">
                    <template x-for="(item, index) in steps" :key="index">
                        <button type="button" @click="goTo(index)" :aria-current="step === index ? 'step' : null" :class="{ 'is-current': step === index, 'is-past': index < step }"><span x-text="index < step ? '✓' : index + 1"></span><span x-text="item.label"></span></button>
                    </template>
                </div>
                <div class="border-b border-slate-200 bg-slate-50 px-6 py-5 sm:px-8">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-sm font-bold text-white" x-text="visible ? step + 1 : 1">1</span>
                        <div>
                            <h2 data-guide-heading tabindex="-1" class="font-semibold text-slate-900" x-text="visible ? steps[step].label : 'Request information'">Request information</h2>
                            <p class="text-sm text-slate-500" x-text="visible ? steps[step].description : 'Complete the details below to start your request.'">Complete the details below to start your request.</p>
                        </div>
                    </div>
                </div>

                <form data-wfh-request @input="refreshValues()" @change="refreshValues()" @submit="prepareSubmission($event)" :novalidate="visible" method="POST" action="{{ route('wfh.requests.store') }}" enctype="multipart/form-data" class="space-y-8 px-6 py-7 sm:px-8" :class="{ 'wfh-guided-form': visible }">
                    @csrf

                    @if ($errors->any())
                        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                            <p class="font-semibold">Your request was not sent.</p>
                            <p class="mt-1">Review the highlighted details and try again.</p>
                            <ul class="mt-2 list-inside list-disc space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div data-guide-step="0" x-show="!visible || step === 0">
                        <p class="mb-2 block text-sm font-semibold text-slate-800">Work arrangement</p>
                        <input type="hidden" name="request_type" value="Work From Home">
                        <div class="wfh-arrangement-option"><span><strong>Work From Home</strong><small>Choose one WFH day per Monday–Sunday week. An administrator may assign a different day.</small></span></div>
                    </div>

                    <div data-guide-step="1" x-show="!visible || step === 1" class="border-t border-slate-100 pt-7">
                        <div class="mb-5 flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700">2</span>
                            <div><h3 class="font-semibold text-slate-900">Schedule</h3><p class="text-sm text-slate-500">Choose your single WFH day and working hours.</p></div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div class="w-full max-w-xs sm:col-span-2">
                                <label for="date-trigger-date_from" class="mb-2 block text-sm font-medium text-slate-700">WFH day <span class="text-red-500">*</span></label>
                                <x-wfh-date-picker name="date_from" selectedDate="{{ old('date_from', $requestedDate) }}" title="Select WFH day" :showQuickSelect="false" :required="true" route="{{ route('wfh.requests.create') }}" year="{{ $year ?? Carbon::now()->year }}" month="{{ $month ?? Carbon::now()->month }}" :years="range(Carbon::now()->year, Carbon::now()->year + 1)" :months="[1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December']" :calendarDays="$calendarDays ?? []" />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">Start time <span class="text-red-500">*</span></label>
                                <x-wfh-time-picker name="start_time" :value="old('start_time')" :required="true" />
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-slate-700">End time <span class="text-red-500">*</span></label>
                                <x-wfh-time-picker name="end_time" :value="old('end_time')" :required="true" />
                            </div>
                        </div>
                    </div>

                    <div data-guide-step="2" x-show="!visible || step === 2" class="border-t border-slate-100 pt-7">
                        <div class="mb-5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-50 text-sm font-bold text-blue-700">3</span>
                                <div><label for="reason" class="font-semibold text-slate-900">Reason or purpose <span class="text-red-500">*</span></label><p class="text-sm text-slate-500">Keep this short and specific for faster approval.</p></div>
                            </div>
                            <span id="charCount" class="shrink-0 text-xs text-slate-500">0 / 500</span>
                        </div>
                        <textarea name="reason" id="reason" rows="5" maxlength="500" required class="block w-full resize-none rounded-lg border-slate-300 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500" placeholder="Briefly explain why you need to work from home.">{{ old('reason') }}</textarea>
                    </div>

                    <div data-guide-step="3" x-show="!visible || step === 3" class="border-t border-slate-100 pt-7">
                        <label for="supporting_document" class="mb-2 block text-sm font-semibold text-slate-800">Supporting document <span class="font-normal text-slate-400">(optional)</span></label>
                        <p class="mb-3 text-xs text-slate-500">Attach any document that supports your request. PDF, DOC, DOCX, JPG, or PNG up to 2 MB.</p>
                        <input id="supporting_document" type="file" name="supporting_document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="block w-full rounded-lg border border-slate-300 bg-slate-50 text-sm text-slate-600 file:mr-4 file:border-0 file:bg-blue-600 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-white hover:file:bg-blue-700">
                    </div>

                    <section data-guide-review x-cloak x-show="visible && step === 4" class="wfh-review-summary" aria-label="Request summary">
                        <h2 class="dashboard-section-title">Your request at a glance</h2>
                        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div><dt>Arrangement</dt><dd x-text="values.request_type"></dd></div>
                            <div><dt>WFH day</dt><dd x-text="values.date_from || 'Not selected'"></dd></div>
                            <div><dt>Working hours</dt><dd x-text="(values.start_time || 'Not selected') + ' – ' + (values.end_time || 'Not selected')"></dd></div>
                            <div><dt>Attachment</dt><dd x-text="values.supporting_document?.name || 'No attachment'"></dd></div>
                            <div class="sm:col-span-2"><dt>Reason</dt><dd class="whitespace-pre-wrap" x-text="values.reason || 'No reason entered'"></dd></div>
                        </dl>
                    </section>

                    <div data-guide-step="4" x-show="!visible || step === 4" class="flex flex-col-reverse gap-4 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs leading-5 text-slate-500">Your request will be sent to your supervisor for review.</p>
                        <button type="submit" class="inline-flex justify-center rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Submit request</button>
                    </div>
                    <p x-cloak x-show="visible && error" x-text="error" class="wfh-guide-error" role="alert"></p>
                    <div x-cloak x-show="visible" class="wfh-step-controls">
                        <button type="button" @click="previous()" :disabled="step === 0" class="dashboard-action dashboard-action-outline disabled:cursor-not-allowed disabled:opacity-40">← Back</button>
                        <span class="text-xs text-slate-500" x-text="`Step ${step + 1} of ${steps.length}`"></span>
                        <button type="button" @click="next()" x-show="step < steps.length - 1" class="dashboard-action">Next in guide →</button>
                        <button type="button" @click="dismiss()" x-show="step === steps.length - 1" class="dashboard-action dashboard-action-outline">Finish guide ✓</button>
                    </div>
                </form>
            </section>

            <aside class="wfh-request-help order-first space-y-5 lg:order-last">
        <section x-cloak x-show="visible" class="wfh-guide" role="region" aria-label="Request walkthrough">
            <div class="flex items-center justify-between gap-4">
                <p class="dashboard-eyebrow">Request walkthrough · <span class="whitespace-nowrap" x-text="`Step ${step + 1} of ${steps.length}`"></span></p>
                <button type="button" @click="dismiss()" class="dashboard-link">Skip guide</button>
            </div>
            <div class="wfh-guide-progress mt-3" aria-hidden="true"><template x-for="(_, index) in steps"><span :class="{ 'is-complete': index <= step }"></span></template></div>
            <p class="wfh-guide-preview mt-3">Explore freely · No fields required</p>
            <div class="wfh-guide-content mt-4 flex flex-col gap-4">
                <span class="wfh-guide-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path :d="steps[step].icon"></path></svg></span>
                <div aria-live="polite" aria-atomic="true" class="max-w-2xl">
                    <h2 class="dashboard-section-title" x-text="steps[step].title"></h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600" x-text="steps[step].description"></p>
                </div>
                <p class="wfh-guide-tip text-xs leading-6" x-text="steps[step].tip"></p>
                <p class="text-xs leading-5 text-slate-500">Use Next in guide to look around, or choose any step above. Your entries stay in place.</p>
            </div>
        </section>


                <section x-show="!visible" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="bg-slate-900 px-5 py-4"><h2 class="font-semibold text-white">WFH guidelines</h2><p class="mt-1 text-sm text-slate-300">Please check these before submitting.</p></div>
                    <ul class="divide-y divide-slate-100 px-5">
                        <li class="flex gap-3 py-4 text-sm leading-5 text-slate-700"><span class="font-bold text-blue-600">01</span><span>Choose <strong>one WFH day per week</strong> (Monday–Sunday).</span></li>
                        <li class="flex gap-3 py-4 text-sm leading-5 text-slate-700"><span class="font-bold text-blue-600">02</span><span>Pending and approved requests reserve that week. An <strong>administrator may move your day</strong>.</span></li>
                        <li class="flex gap-3 py-4 text-sm leading-5 text-slate-700"><span class="font-bold text-blue-600">03</span><span>Stay reachable on chat or video throughout working hours.</span></li>
                        <li class="flex gap-3 py-4 text-sm leading-5 text-slate-700"><span class="font-bold text-blue-600">04</span><span>Ensure your workspace and internet connection are ready.</span></li>
                    </ul>
                </section>
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-5"><p class="text-sm leading-5 text-blue-900"><strong>What happens next?</strong><br>Your supervisor will review the request and you can track its status under My Requests.</p></div>
            </aside>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const reasonTextarea = document.getElementById('reason');
            const charCount = document.getElementById('charCount');

            if (reasonTextarea && charCount) {
                charCount.textContent = reasonTextarea.value.length + ' / 500';
                reasonTextarea.addEventListener('input', function() {
                    charCount.textContent = this.value.length + ' / 500';
                });
            }
        });
    </script>
    @endpush
</x-dashboard-layout>
