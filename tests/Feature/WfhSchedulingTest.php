<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\WfhRequest;
use App\Models\WorkSchedule;
use App\Notifications\WfhRequestRescheduled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WfhSchedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_selects_one_day_and_server_sets_both_storage_dates(): void
    {
        $employee = $this->employee();
        $this->actingAs($employee->user)->post(route('wfh.requests.store'), $this->payload())
            ->assertRedirect(route('wfh.my-requests'))->assertSessionHasNoErrors();
        $request = WfhRequest::sole();
        $this->assertSame('Work From Home', $request->request_type);
        $this->assertSame('2026-12-28', $request->date_from->toDateString());
        $this->assertTrue($request->date_from->isSameDay($request->date_to));
    }

    #[DataProvider('invalidArrangements')]
    public function test_other_arrangements_are_rejected(string $arrangement): void
    {
        $employee = $this->employee();
        $this->actingAs($employee->user)->post(route('wfh.requests.store'), [...$this->payload(), 'request_type' => $arrangement])
            ->assertSessionHasErrors('request_type');
        $this->assertDatabaseCount('wfh_requests', 0);
    }

    public static function invalidArrangements(): array
    {
        return [['Remote Work'], ['Hybrid Work']];
    }

    public function test_a_date_range_is_rejected(): void
    {
        $employee = $this->employee();
        $this->actingAs($employee->user)->post(route('wfh.requests.store'), [...$this->payload(), 'date_to' => '2026-12-29'])
            ->assertSessionHasErrors('date_to');
        $this->assertDatabaseCount('wfh_requests', 0);
    }

    #[DataProvider('reservedStatuses')]
    public function test_another_day_in_the_same_week_is_rejected_even_across_years(string $status): void
    {
        $employee = $this->employee();
        $this->requestFor($employee, '2026-12-28', $status);
        $this->actingAs($employee->user)->post(route('wfh.requests.store'), [...$this->payload(), 'date_from' => '2027-01-03'])
            ->assertSessionHasErrors('date_from');
        $this->assertDatabaseCount('wfh_requests', 1);
    }

    public static function reservedStatuses(): array
    {
        return [['pending'], ['approved']];
    }

    public function test_rejected_requests_and_other_employees_do_not_reserve_the_week(): void
    {
        $employee = $this->employee();
        $this->requestFor($employee, '2026-12-28', 'rejected');
        $this->requestFor($this->employee(), '2026-12-29');
        $this->actingAs($employee->user)->post(route('wfh.requests.store'), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('wfh.my-requests'));
    }

    public function test_monday_starts_a_new_week(): void
    {
        $employee = $this->employee();
        $this->requestFor($employee, '2026-12-27');
        $this->actingAs($employee->user)->post(route('wfh.requests.store'), $this->payload())
            ->assertSessionHasNoErrors()->assertRedirect(route('wfh.my-requests'));
    }

    #[DataProvider('reservedStatuses')]
    public function test_admin_can_move_a_request_and_the_change_is_audited_and_notified(string $status): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = $this->employee();
        $request = $this->requestFor($employee, '2026-12-28', $status);
        Notification::fake();

        $this->actingAs($admin)->patch(route('wfh.requests.reschedule', $request), ['wfh_date' => '2026-12-30', 'reason' => 'Team coverage on Monday.'])
            ->assertSessionHasNoErrors()->assertRedirect(route('wfh.approval.review', $request));
        $request->refresh();
        $this->assertSame('2026-12-30', $request->date_from->toDateString());
        $this->assertTrue($request->date_from->isSameDay($request->date_to));
        $this->assertSame($status, $request->status);
        $log = AuditLog::where('event', 'wfh_request.rescheduled')->sole();
        $this->assertSame('2026-12-28', $log->metadata['previous_date_from']);
        $this->assertSame('2026-12-30', $log->metadata['date_from']);
        Notification::assertSentTo($employee->user, WfhRequestRescheduled::class);
        $this->get(route('wfh.approval.review', $request))->assertOk();
        $this->actingAs($employee->user)->get(route('wfh.requests.show', $request))->assertSee('Team coverage on Monday.');
    }

    #[DataProvider('nonAdminRoles')]
    public function test_only_admin_can_override_the_day(string $role): void
    {
        $employee = $this->employee();
        $request = $this->requestFor($employee, '2026-12-28');
        $user = $role === 'employee' ? $employee->user : User::factory()->create(['role' => $role]);
        $this->actingAs($user)->patch(route('wfh.requests.reschedule', $request), ['wfh_date' => '2026-12-30', 'reason' => 'Changed day.'])->assertForbidden();
        $this->assertSame('2026-12-28', $request->fresh()->date_from->toDateString());
    }

    public static function nonAdminRoles(): array
    {
        return [['employee'], ['supervisor']];
    }

    public function test_admin_cannot_move_into_an_already_reserved_week(): void
    {
        $employee = $this->employee();
        $request = $this->requestFor($employee, '2026-12-28');
        $this->requestFor($employee, '2027-01-04', 'approved');
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('wfh.requests.reschedule', $request), ['wfh_date' => '2027-01-06', 'reason' => 'Move week.'])
            ->assertSessionHasErrors('wfh_date');
        $this->assertSame('2026-12-28', $request->fresh()->date_from->toDateString());
    }

    public function test_day_with_recorded_attendance_cannot_be_changed(): void
    {
        $employee = $this->employee();
        $request = $this->requestFor($employee, '2026-12-28', 'approved');
        Attendance::create(['employee_id' => $employee->id, 'wfh_request_id' => $request->id, 'date' => '2026-12-28', 'time_in' => '08:00', 'status' => 'present']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('wfh.requests.reschedule', $request), ['wfh_date' => '2026-12-30', 'reason' => 'Move day.'])
            ->assertSessionHasErrors('wfh_date');
        $this->assertSame('2026-12-28', $request->fresh()->date_from->toDateString());
    }

    public function test_reschedule_requires_a_valid_day_and_reason(): void
    {
        $request = $this->requestFor($this->employee(), '2026-12-28');
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('wfh.requests.reschedule', $request), ['wfh_date' => 'not-a-date'])
            ->assertSessionHasErrors(['wfh_date', 'reason']);
    }

    public function test_admin_cannot_move_a_request_to_a_day_with_existing_attendance(): void
    {
        $employee = $this->employee();
        $request = $this->requestFor($employee, '2026-12-28', 'approved');
        Attendance::create(['employee_id' => $employee->id, 'date' => '2026-12-30', 'time_in' => '08:00', 'status' => 'present']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('wfh.requests.reschedule', $request), ['wfh_date' => '2026-12-30', 'reason' => 'Move day.'])
            ->assertSessionHasErrors('wfh_date');
    }

    public function test_approving_legacy_requests_cannot_bypass_the_weekly_limit(): void
    {
        $employee = $this->employee();
        $request = $this->requestFor($employee, '2026-12-28');
        $this->requestFor($employee, '2026-12-30', 'approved');
        $admin = $this->employee()->user;
        $admin->update(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('wfh.requests.approval', $request), ['status' => 'approved'])
            ->assertSessionHasErrors('status');
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_legacy_ranges_must_be_reduced_to_one_day_before_approval(): void
    {
        $request = $this->requestFor($this->employee(), '2026-12-28');
        $request->update(['date_to' => '2026-12-30']);
        $admin = $this->employee()->user;
        $admin->update(['role' => 'admin']);
        $this->actingAs($admin)->patch(route('wfh.requests.approval', $request), ['status' => 'approved'])
            ->assertSessionHasErrors('status');
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_rejected_requests_cannot_be_rescheduled(): void
    {
        $request = $this->requestFor($this->employee(), '2026-12-28', 'rejected');
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('wfh.requests.reschedule', $request), ['wfh_date' => '2026-12-30', 'reason' => 'Move day.'])
            ->assertSessionHasErrors('wfh_date');
    }

    private function employee(): Employee
    {
        $department = Department::firstOrCreate(['name' => 'Operations']);
        $schedule = WorkSchedule::firstOrCreate(['name' => 'Regular'], ['days_json' => '[]', 'time_in' => '08:00', 'time_out' => '17:00']);

        return Employee::factory()->create(['department_id' => $department->id, 'work_schedule_id' => $schedule->id]);
    }

    private function requestFor(Employee $employee, string $date, string $status = 'pending'): WfhRequest
    {
        return WfhRequest::create(['employee_id' => $employee->id, ...$this->payload(), 'date_from' => $date, 'date_to' => $date, 'status' => $status]);
    }

    private function payload(): array
    {
        return ['request_type' => 'Work From Home', 'date_from' => '2026-12-28', 'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Complete planned tasks from home.'];
    }
}
