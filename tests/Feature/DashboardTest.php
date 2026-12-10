<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\WfhRequest;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_dashboard_only_displays_their_own_requests_and_calendar(): void
    {
        $this->travelTo('2026-12-08 10:00:00');
        $user = User::factory()->create(['role' => 'employee']);
        $department = Department::create(['name' => 'Operations']);
        $schedule = WorkSchedule::create(['name' => 'Regular', 'days_json' => '[]', 'time_in' => '08:00', 'time_out' => '17:00']);
        $employee = Employee::factory()->create(['user_id' => $user->id, 'department_id' => $department->id, 'work_schedule_id' => $schedule->id]);
        $otherEmployee = Employee::factory()->create(['department_id' => $department->id, 'work_schedule_id' => $schedule->id]);
        $attributes = ['request_type' => 'Work From Home', 'date_from' => '2026-12-10', 'date_to' => '2026-12-11', 'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Remote work', 'status' => 'approved'];
        $ownRequest = WfhRequest::create(['employee_id' => $employee->id, ...$attributes]);
        $otherRequest = WfhRequest::create(['employee_id' => $otherEmployee->id, ...$attributes]);
        $pendingRequest = WfhRequest::create(['employee_id' => $employee->id, ...$attributes, 'status' => 'pending']);
        WfhRequest::create(['employee_id' => $otherEmployee->id, ...$attributes, 'status' => 'pending']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('recentRequests', fn ($requests): bool => $requests->count() === 2 && $requests->contains($ownRequest) && $requests->contains($pendingRequest))
            ->assertViewHas('calendarRequests', fn ($requests): bool => $requests->modelKeys() === [$ownRequest->id])
            ->assertViewHas('pendingRequestCount', 1)
            ->assertSee('href="'.route('my-profile').'"', false)
            ->assertSee('href="'.route('my-work-schedule').'"', false)
            ->assertSee('href="'.route('wfh.requests.create').'"', false)
            ->assertSee('December 10, 2026, approved WFH')
            ->assertSee(route('wfh.requests.show', $ownRequest), false)
            ->assertDontSee(route('wfh.requests.show', $otherRequest).'"', false);
    }

    public function test_employee_without_a_profile_sees_an_empty_workspace(): void
    {
        $user = User::factory()->create(['role' => 'employee']);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('recentRequests', fn ($requests): bool => $requests->isEmpty())
            ->assertViewHas('calendarRequests', fn ($requests): bool => $requests->isEmpty())
            ->assertViewHas('pendingRequestCount', 0);
    }

    public function test_pending_requests_do_not_present_today_as_an_approved_workday(): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $user = User::factory()->create(['role' => 'employee']);
        $department = Department::create(['name' => 'Operations']);
        $employee = Employee::create([
            'user_id' => $user->id, 'department_id' => $department->id, 'employee_number' => 'DASH-001',
            'first_name' => 'Mia', 'last_name' => 'Santos', 'position' => 'Staff', 'date_hired' => '2025-01-01', 'status' => 'active',
        ]);
        $employee->wfhRequests()->create([
            'request_type' => 'Work From Home', 'date_from' => '2026-12-10', 'date_to' => '2026-12-10',
            'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Complete reports.', 'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertSee('No approved WFH today')
            ->assertSee('Plan your next workday')
            ->assertDontSee('Start your workday');
    }

    #[TestWith([false, false, 'Start your workday'])]
    #[TestWith([true, false, 'Manage attendance'])]
    #[TestWith([true, true, 'Your workday is complete'])]
    public function test_employee_dashboard_matches_the_next_action_to_attendance(bool $started, bool $finished, string $expected): void
    {
        $this->travelTo('2026-12-10 09:00:00');
        $user = User::factory()->create(['role' => 'employee']);
        $department = Department::create(['name' => 'Operations']);
        $employee = Employee::create([
            'user_id' => $user->id, 'department_id' => $department->id, 'employee_number' => 'DASH-001',
            'first_name' => 'Mia', 'last_name' => 'Santos', 'position' => 'Staff', 'date_hired' => '2025-01-01', 'status' => 'active',
        ]);
        $employee->wfhRequests()->create([
            'request_type' => 'Work From Home', 'date_from' => '2026-12-10', 'date_to' => '2026-12-10',
            'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Complete reports.', 'status' => 'approved',
        ]);
        if ($started) {
            Attendance::create([
                'employee_id' => $employee->id, 'date' => '2026-12-10', 'time_in' => '08:00',
                'time_out' => $finished ? '17:00' : null, 'status' => 'present',
            ]);
        }

        $this->actingAs($user)->get(route('dashboard'))
            ->assertSee($expected)
            ->assertSee('8:00 AM – 5:00 PM');
    }

    public function test_week_preview_includes_approved_days_across_a_month_boundary(): void
    {
        $this->travelTo('2026-12-31 09:00:00');
        $user = User::factory()->create(['role' => 'employee']);
        $department = Department::create(['name' => 'Operations']);
        $employee = Employee::create([
            'user_id' => $user->id, 'department_id' => $department->id, 'employee_number' => 'DASH-001',
            'first_name' => 'Mia', 'last_name' => 'Santos', 'position' => 'Staff', 'date_hired' => '2025-01-01', 'status' => 'active',
        ]);
        $employee->wfhRequests()->create([
            'request_type' => 'Work From Home', 'date_from' => '2027-01-01', 'date_to' => '2027-01-01',
            'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Complete reports.', 'status' => 'approved',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertSee('January 1, 2027, approved WFH')
            ->assertSee('This week');
    }

    public function test_admin_sees_the_operations_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Operations overview')
            ->assertSee('Attendance corrections')
            ->assertSee('Accomplishments')
            ->assertSee('What needs attention');
    }

    public function test_admin_workspace_does_not_link_to_employee_self_service_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['dashboard', 'wfh.approval'] as $route) {
            $this->actingAs($admin)->get(route($route))
                ->assertOk()
                ->assertDontSee('href="'.route('my-profile').'"', false)
                ->assertDontSee('href="'.route('my-work-schedule').'"', false)
                ->assertDontSee('href="'.route('wfh.my-requests').'"', false)
                ->assertDontSee('href="'.route('wfh.requests.create').'"', false)
                ->assertDontSee('href="'.route('attendance.time-in-out').'"', false)
                ->assertDontSee('href="'.route('accomplishments.reports').'"', false)
                ->assertDontSee('Stay connected to your schedule');
        }
    }

    public function test_admin_tools_are_grouped_by_purpose_and_current_section_is_visible(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertSee('Admin tools')
            ->assertSee('People')
            ->assertSee('System')
            ->assertSee('User accounts')
            ->assertSee('Employee profiles');

        $this->get(route('admin.roles'))
            ->assertSee('aria-label="System tools"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('User accounts');
    }
}
