<?php

namespace App\Http\Controllers;

use App\AuditLogger;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Models\WfhRequest;
use App\Notifications\WfhRequestRescheduled;
use App\Notifications\WfhRequestReviewed;
use App\Notifications\WfhRequestSubmitted;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WfhRequestController extends Controller
{
    public function index(): View
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(404, 'Employee profile not found');
        }

        $requests = $employee->wfhRequests()->orderBy('created_at', 'desc')->get();

        $total = $requests->count();
        $approved = $requests->where('status', 'approved')->count();
        $pending = $requests->where('status', 'pending')->count();
        $rejected = $requests->where('status', 'rejected')->count();

        return view('wfh.my-requests', compact('requests', 'total', 'approved', 'pending', 'rejected'));
    }

    public function calendar(Request $request): RedirectResponse
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(404, 'Employee profile not found');
        }

        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'date' => ['nullable', 'date'],
        ]);

        return redirect()->route('my-work-schedule', $filters);
    }

    public function create(): View
    {
        Gate::authorize('create', WfhRequest::class);

        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(404, 'Employee profile not found');
        }

        $filters = request()->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $requestedDate = $filters['date'] ?? '';
        $requestedDay = $requestedDate ? Carbon::parse($requestedDate) : today();
        $year = $filters['year'] ?? $requestedDay->year;
        $month = $filters['month'] ?? $requestedDay->month;

        $carbon = Carbon::create($year, $month, 1);
        $daysInMonth = $carbon->daysInMonth;
        $firstDay = $carbon->dayOfWeek;
        $today = Carbon::now();

        $calendarDays = [];
        $selectedDate = request()->get('date', Carbon::now()->format('Y-m-d'));

        // Previous month days
        $prevMonth = $carbon->copy()->subMonth();
        for ($i = $firstDay; $i > 0; $i--) {
            $calendarDays[] = [
                'day' => $prevMonth->daysInMonth - $i + 1,
                'date' => $prevMonth->copy()->day($prevMonth->daysInMonth - $i + 1)->format('Y-m-d'),
                'isCurrentMonth' => false,
                'isSelected' => false,
                'isToday' => false,
            ];
        }

        // Current month days
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::create($year, $month, $day);
            $dateStr = $date->format('Y-m-d');
            $calendarDays[] = [
                'day' => $day,
                'date' => $dateStr,
                'isCurrentMonth' => true,
                'isSelected' => $dateStr === $selectedDate,
                'isToday' => $date->isSameDay($today),
            ];
        }

        // Next month days
        $remainingDays = 42 - count($calendarDays);
        for ($day = 1; $day <= $remainingDays; $day++) {
            $calendarDays[] = [
                'day' => $day,
                'date' => $carbon->copy()->addMonth()->day($day)->format('Y-m-d'),
                'isCurrentMonth' => false,
                'isSelected' => false,
                'isToday' => false,
            ];
        }

        $isFirstRequest = ! $employee->wfhRequests()->exists();

        return view('wfh.create-request', compact('employee', 'year', 'month', 'calendarDays', 'isFirstRequest', 'requestedDate'));
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('create', WfhRequest::class);

        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(404, 'Employee profile not found');
        }

        $data = $request->validate([
            'request_type' => ['sometimes', 'required', 'in:Work From Home'],
            'date_from' => ['required', 'date'],
            'date_to' => ['sometimes', 'required', 'date', 'same:date_from'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['required', 'string', 'max:500'],
            'supporting_document' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:2048'],
        ]);

        $data['request_type'] = 'Work From Home';
        $data['date_from'] = Carbon::parse($data['date_from'])->toDateString();
        $data['date_to'] = $data['date_from'];
        unset($data['supporting_document']);
        $data['start_time'] .= ':00';
        $data['end_time'] .= ':00';

        $wfhRequest = DB::transaction(function () use ($employee, $data, $request): WfhRequest {
            Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($employee->wfhRequests()->reservingWeek($data['date_from'])->exists()) {
                throw ValidationException::withMessages(['date_from' => 'You may choose only one WFH day per Monday–Sunday week. A pending or approved request already reserves this week.']);
            }
            if ($request->hasFile('supporting_document')) {
                $data['supporting_document'] = $request->file('supporting_document')->store('wfh_documents', 'local');
            }

            return WfhRequest::create([...$data, 'employee_id' => $employee->id, 'status' => 'pending']);
        });
        $wfhRequest->load('employee');

        $auditLogger->record(
            $request->user(),
            'wfh_request.submitted',
            $wfhRequest,
            'Submitted a Work From Home request.',
            [
                'employee' => $employee->first_name.' '.$employee->last_name,
                'arrangement' => $wfhRequest->request_type,
                'date_from' => $wfhRequest->date_from->toDateString(),
                'date_to' => $wfhRequest->date_to->toDateString(),
                'start_time' => $wfhRequest->start_time,
                'end_time' => $wfhRequest->end_time,
                'reason' => $wfhRequest->reason,
                'supporting_document_uploaded' => $wfhRequest->supporting_document !== null,
            ],
            $request,
        );

        User::query()
            ->whereIn('role', ['admin', 'supervisor'])
            ->each(fn (User $user) => $user->notify(new WfhRequestSubmitted($wfhRequest)));

        return redirect()->route('wfh.my-requests')
            ->with('success', 'Your WFH request was sent for review.')
            ->with('submitted_request_id', $wfhRequest->id);
    }

    public function show(WfhRequest $wfhRequest): View
    {
        Gate::authorize('view', $wfhRequest);

        $dateChanges = AuditLog::where('auditable_type', WfhRequest::class)->where('auditable_id', $wfhRequest->id)
            ->where('event', 'wfh_request.rescheduled')->latest()->get();

        return view('wfh.show-request', compact('wfhRequest', 'dateChanges'));
    }

    public function downloadSupportingDocument(WfhRequest $wfhRequest): StreamedResponse
    {
        Gate::authorize('viewDocument', $wfhRequest);

        return $this->downloadDocument($wfhRequest->supporting_document, 'wfh-supporting-document');
    }

    public function downloadReviewerDocument(WfhRequest $wfhRequest): StreamedResponse
    {
        Gate::authorize('viewDocument', $wfhRequest);

        return $this->downloadDocument($wfhRequest->reviewer_document, 'wfh-reviewer-document');
    }

    public function approval(): View
    {
        Gate::authorize('viewAny', WfhRequest::class);

        $pendingRequests = WfhRequest::query()
            ->with(['employee.user', 'employee.department'])
            ->where('status', 'pending')
            ->oldest('created_at')
            ->get();

        $recentDecisions = WfhRequest::query()
            ->with('employee.user')
            ->whereIn('status', ['approved', 'rejected'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('wfh.approval', compact('pendingRequests', 'recentDecisions'));
    }

    public function review(WfhRequest $wfhRequest): View
    {
        Gate::authorize('approve', $wfhRequest);

        abort_unless($wfhRequest->status === 'pending' || ($wfhRequest->status === 'approved' && auth()->user()->can('reschedule', $wfhRequest)), 404);

        $wfhRequest->load(['employee.user', 'employee.department']);

        return view('wfh.review-request', compact('wfhRequest'));
    }

    public function updateApproval(Request $request, WfhRequest $wfhRequest, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('approve', $wfhRequest);

        if ($wfhRequest->status !== 'pending') {
            return redirect()->route('wfh.approval')
                ->with('approval_error', 'This WFH request has already been reviewed.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'reviewer_document' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:2048'],
        ]);

        $approver = $request->user()->employee;

        $reviewerDocument = $wfhRequest->reviewer_document;

        if ($request->hasFile('reviewer_document')) {
            $reviewerDocument = $request->file('reviewer_document')->store('wfh_reviewer_documents', 'local');
        }

        DB::transaction(function () use ($wfhRequest, $data, $reviewerDocument, $approver, $request): void {
            Employee::whereKey($wfhRequest->employee_id)->lockForUpdate()->firstOrFail();
            $wfhRequest->refresh();
            if ($wfhRequest->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'This request has already been reviewed.']);
            }
            if ($data['status'] === 'approved') {
                if ($wfhRequest->request_type !== 'Work From Home' || ! $wfhRequest->date_from->isSameDay($wfhRequest->date_to)) {
                    throw ValidationException::withMessages(['status' => 'Only a single Work From Home day can be approved. Ask an administrator to select one day first.']);
                }
                if (WfhRequest::where('employee_id', $wfhRequest->employee_id)->whereKeyNot($wfhRequest->id)->reservingWeek($wfhRequest->date_from)->exists()) {
                    throw ValidationException::withMessages(['status' => 'Another pending or approved request already reserves this employee’s WFH day for the week.']);
                }
            }
            $wfhRequest->update([
                'status' => $data['status'],
                'remarks' => $data['remarks'] ?? null,
                'reviewer_document' => $reviewerDocument,
                'approver_id' => $approver?->id,
                'reviewed_by_user_id' => $request->user()->id,
                'approved_at' => $data['status'] === 'approved' ? now() : null,
            ]);
        });

        $auditLogger->record(
            $request->user(),
            'wfh_request.'.$data['status'],
            $wfhRequest,
            $data['status'] === 'approved' ? 'Approved a Work From Home request.' : 'Rejected a Work From Home request.',
            [
                'employee' => $wfhRequest->employee->first_name.' '.$wfhRequest->employee->last_name,
                'previous_status' => 'pending',
                'new_status' => $data['status'],
                'date_from' => $wfhRequest->date_from->toDateString(),
                'date_to' => $wfhRequest->date_to->toDateString(),
                'decision_note' => $data['remarks'] ?? null,
                'reviewer_document_uploaded' => $request->hasFile('reviewer_document'),
            ],
            $request,
        );

        $wfhRequest->load('employee.user');
        $wfhRequest->employee->user?->notify(new WfhRequestReviewed($wfhRequest));

        $message = $data['status'] === 'approved'
            ? 'WFH request approved successfully.'
            : 'WFH request was not approved.';

        return redirect()->route('wfh.approval')->with('approval_success', $message);
    }

    public function reschedule(Request $request, WfhRequest $wfhRequest, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('reschedule', $wfhRequest);
        $data = $request->validate([
            'wfh_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $previousDate = DB::transaction(function () use ($wfhRequest, $data, $request, $auditLogger): string {
            Employee::whereKey($wfhRequest->employee_id)->lockForUpdate()->firstOrFail();
            $wfhRequest->refresh();
            if (! in_array($wfhRequest->status, ['pending', 'approved'], true)) {
                throw ValidationException::withMessages(['wfh_date' => 'Only pending or approved requests can be rescheduled.']);
            }
            $hasAttendance = Attendance::where('employee_id', $wfhRequest->employee_id)
                ->where(function ($query) use ($wfhRequest, $data): void {
                    $query->where('wfh_request_id', $wfhRequest->id)
                        ->orWhereBetween('date', [$wfhRequest->date_from->copy()->startOfDay(), $wfhRequest->date_to->copy()->endOfDay()])
                        ->orWhereDate('date', $data['wfh_date']);
                })->exists();
            if ($hasAttendance) {
                throw ValidationException::withMessages(['wfh_date' => 'This schedule has recorded attendance and cannot be changed.']);
            }
            if (WfhRequest::where('employee_id', $wfhRequest->employee_id)->whereKeyNot($wfhRequest->id)->reservingWeek($data['wfh_date'])->exists()) {
                throw ValidationException::withMessages(['wfh_date' => 'Another pending or approved request already reserves this week. Choose a different week or resolve that request first.']);
            }
            $previous = ['previous_arrangement' => $wfhRequest->request_type, 'previous_date_from' => $wfhRequest->date_from->toDateString(), 'previous_date_to' => $wfhRequest->date_to->toDateString()];
            $wfhRequest->update(['request_type' => 'Work From Home', 'date_from' => $data['wfh_date'], 'date_to' => $data['wfh_date']]);
            $auditLogger->record($request->user(), 'wfh_request.rescheduled', $wfhRequest, 'Administrator changed the WFH day.', [
                ...$previous, 'date_from' => $data['wfh_date'], 'date_to' => $data['wfh_date'], 'reason' => $data['reason'],
            ], $request);

            return $previous['previous_date_from'];
        });

        $wfhRequest->load('employee.user');
        $wfhRequest->employee->user?->notify(new WfhRequestRescheduled($wfhRequest, $previousDate, $data['reason']));

        return redirect()->route('wfh.approval.review', $wfhRequest)->with('schedule_success', 'WFH day changed. The employee has been notified.');
    }

    private function downloadDocument(?string $path, string $downloadName): StreamedResponse
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($path, $downloadName.($extension ? '.'.$extension : ''));
    }
}
