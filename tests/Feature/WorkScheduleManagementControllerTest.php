<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WfhRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkScheduleManagementControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_combined_schedule_shows_requests_without_treating_pending_hours_as_approved(): void
    {
        $this->travelTo('2026-12-09 09:00:00');
        $employee = $this->createEmployee();
        $pending = WfhRequest::create([
            'employee_id' => $employee->id, 'request_type' => 'Work From Home',
            'date_from' => '2026-12-10', 'date_to' => '2026-12-10',
            'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Prepare inventory.',
            'status' => 'pending',
        ]);

        $this->actingAs($employee->user)->get(route('my-work-schedule', ['date' => '2026-12-10']))
            ->assertSee('Pending review')
            ->assertSee('Requested hours only')
            ->assertDontSee('WFH Calendar')
            ->assertViewHas('calendarDates', fn ($dates): bool => $dates->count() === 42 && $dates->first()->toDateString() === '2026-11-30')
            ->assertViewHas('calendarRequests', fn ($requests): bool => $requests->modelKeys() === [$pending->id])
            ->assertViewHas('selectedDayPlan', fn (array $plan): bool => $plan['paid_minutes'] === 0 && $plan['request'] === null);
    }

    public function test_old_wfh_calendar_redirects_to_my_schedule_preserving_the_selected_month(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee->user)->get(route('wfh.calendar', ['year' => 2027, 'month' => 1]))
            ->assertRedirect(route('my-work-schedule', ['year' => 2027, 'month' => 1]));
    }

    public function test_request_form_starts_with_the_day_selected_in_my_schedule(): void
    {
        $employee = $this->createEmployee();

        $this->actingAs($employee->user)->get(route('wfh.requests.create', ['date' => '2027-01-14']))
            ->assertViewHas('requestedDate', '2027-01-14')
            ->assertViewHas('year', 2027)
            ->assertViewHas('month', 1)
            ->assertSee('value="2027-01-14"', false);
    }

    public function test_rejected_request_displays_supervisor_feedback_without_approved_hours(): void
    {
        $employee = $this->createEmployee();
        $wfhRequest = WfhRequest::create([
            'employee_id' => $employee->id, 'request_type' => 'Work From Home',
            'date_from' => '2026-12-10', 'date_to' => '2026-12-10',
            'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Prepare inventory.',
            'status' => 'rejected', 'remarks' => 'Please attend the team meeting in person.',
        ]);

        $this->actingAs($employee->user)->get(route('my-work-schedule', ['date' => '2026-12-10']))
            ->assertSee('Not approved')
            ->assertSee('Please attend the team meeting in person.')
            ->assertSee(route('wfh.requests.show', $wfhRequest))
            ->assertViewHas('selectedDayPlan', fn (array $plan): bool => $plan['paid_minutes'] === 0 && $plan['request'] === null);
    }

    public function test_month_navigation_always_has_a_selected_day_with_details(): void
    {
        $this->travelTo('2026-12-09 09:00:00');
        $employee = $this->createEmployee();

        $this->actingAs($employee->user)->get(route('my-work-schedule', ['year' => 2027, 'month' => 2]))
            ->assertViewHas('selectedDate', fn ($date): bool => $date->toDateString() === '2027-02-01')
            ->assertViewHas('calendarDates', fn ($dates): bool => $dates->contains(fn ($date): bool => $date->toDateString() === '2027-02-01'));
    }

    public function test_calendar_includes_boundary_holidays_and_excludes_other_employees_requests(): void
    {
        $this->travelTo('2026-12-09 09:00:00');
        $employee = $this->createEmployee();
        $other = Employee::create([
            ...$employee->only(['department_id', 'first_name', 'last_name', 'position', 'date_hired', 'status']),
            'user_id' => User::factory()->create(['role' => 'employee'])->id,
            'employee_number' => 'EMP-1002',
        ]);
        WfhRequest::create([
            'employee_id' => $other->id, 'request_type' => 'Work From Home',
            'date_from' => '2026-12-10', 'date_to' => '2026-12-10',
            'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Private request reason.', 'status' => 'pending',
        ]);
        Holiday::create(['name' => 'New Year office holiday', 'date' => '2027-01-01', 'is_active' => true, 'is_recurring' => false]);

        $this->actingAs($employee->user)->get(route('my-work-schedule', ['year' => 2026, 'month' => 12]))
            ->assertSee('New Year office holiday')
            ->assertDontSee('Private request reason.')
            ->assertViewHas('calendarRequests', fn ($requests): bool => $requests->isEmpty());
    }

    public function test_employee_schedule_uses_an_approved_wfh_request_as_its_source_of_truth(): void
    {
        $this->travelTo('2026-09-28 09:00:00');
        $employee = $this->createEmployee();
        WfhRequest::create([
            'employee_id' => $employee->id,
            'request_type' => 'Work From Home',
            'date_from' => '2026-09-28',
            'date_to' => '2026-09-30',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'reason' => 'Focused remote work.',
            'status' => 'approved',
        ]);

        $this->actingAs($employee->user)
            ->get(route('my-work-schedule', ['year' => 2026, 'month' => 9, 'date' => '2026-09-28']))
            ->assertOk()
            ->assertSee('Approved WFH workday')
            ->assertSee('9:00 AM – 6:00 PM')
            ->assertSee('Approved WFH request');
    }

    public function test_pending_wfh_request_does_not_create_an_employee_schedule(): void
    {
        $this->travelTo('2026-09-28 09:00:00');
        $employee = $this->createEmployee();
        WfhRequest::create([
            'employee_id' => $employee->id,
            'request_type' => 'Work From Home',
            'date_from' => '2026-09-28',
            'date_to' => '2026-09-28',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'reason' => 'Pending review.',
            'status' => 'pending',
        ]);

        $this->actingAs($employee->user)
            ->get(route('my-work-schedule'))
            ->assertOk()
            ->assertSee('No approved WFH schedule today')
            ->assertDontSee('Approved WFH workday');
    }

    public function test_employee_can_only_time_in_for_an_approved_wfh_request(): void
    {
        $this->travelTo('2026-09-28 09:00:00');
        $employee = $this->createEmployee();

        $this->actingAs($employee->user)
            ->post(route('attendance.time-in'))
            ->assertSessionHas('attendance_error', 'You can time in after an administrator approves your WFH request.');

        WfhRequest::create([
            'employee_id' => $employee->id,
            'request_type' => 'Work From Home',
            'date_from' => '2026-09-28',
            'date_to' => '2026-09-28',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'reason' => 'Approved remote work.',
            'status' => 'approved',
        ]);

        $this->post(route('attendance.time-in'))
            ->assertRedirect(route('attendance.time-in-out'));

        $this->assertDatabaseHas('attendance', [
            'employee_id' => $employee->id,
            'date' => '2026-09-28 00:00:00',
            'wfh_request_id' => $employee->approvedWfhRequestFor('2026-09-28')->id,
        ]);
    }

    private function createEmployee(): Employee
    {
        $user = User::factory()->create(['role' => 'employee']);
        $department = Department::create(['name' => 'Information Technology']);

        return Employee::create([
            'user_id' => $user->id,
            'employee_number' => 'EMP-1001',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'department_id' => $department->id,
            'position' => 'Developer',
            'date_hired' => '2025-01-01',
            'status' => 'active',
        ]);
    }
}
