<?php

namespace Tests\Feature;

use App\Models\AccomplishmentReport;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\WfhRequest;
use App\Support\EmployeeProfileProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministratorApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_without_employee_profile_can_approve_wfh_and_is_identified_to_the_owner(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Approval Administrator']);
        $employee = $this->employee();
        $wfh = WfhRequest::create([
            'employee_id' => $employee->id, 'request_type' => 'Work From Home', 'date_from' => '2026-12-10', 'date_to' => '2026-12-10',
            'start_time' => '08:00:00', 'end_time' => '17:00:00', 'reason' => 'Focused work', 'status' => 'pending',
        ]);

        $this->actingAs($admin)->patch(route('wfh.requests.approval', $wfh), ['status' => 'approved'])
            ->assertRedirect(route('wfh.approval'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('wfh_requests', ['id' => $wfh->id, 'status' => 'approved', 'reviewed_by_user_id' => $admin->id]);
        $this->assertNull($admin->employee);
        $this->actingAs($employee->user)->get(route('wfh.requests.show', $wfh))->assertSee('Approval Administrator');
    }

    public function test_administrator_without_employee_profile_can_approve_an_attendance_correction(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = $this->employee();
        $attendance = Attendance::create(['employee_id' => $employee->id, 'date' => '2026-12-10', 'time_in' => '08:10:00', 'status' => 'late']);
        $correction = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'attendance_id' => $attendance->id,
            'requested_time_in' => '08:00:00', 'requested_time_out' => '17:00:00', 'reason' => 'Verified hours', 'status' => 'pending',
        ]);

        $this->actingAs($admin)->patch(route('approvals.attendance-corrections.update', $correction), ['status' => 'approved'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendance_corrections', ['id' => $correction->id, 'status' => 'approved', 'reviewed_by_user_id' => $admin->id]);
        $this->assertDatabaseHas('attendance', ['id' => $attendance->id, 'time_out' => '17:00:00', 'status' => 'present']);
        $this->get(route('approvals.attendance-corrections'))->assertOk();
    }

    public function test_administrator_without_employee_profile_can_review_an_accomplishment_and_appears_in_review_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Review Administrator']);
        $employee = $this->employee();
        $report = AccomplishmentReport::create([
            'employee_id' => $employee->id, 'date' => '2026-12-10', 'summary' => 'Completed work', 'status' => 'submitted', 'submitted_at' => now(),
        ]);

        $this->actingAs($admin)->patch(route('approvals.accomplishment-reports.update', $report), [])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('accomplishment_reports', ['id' => $report->id, 'status' => 'reviewed', 'reviewed_by_user_id' => $admin->id]);
        $this->get(route('approvals.accomplishment-reports'))->assertSee('Review Administrator');
    }

    public function test_migration_preserves_the_user_identity_of_existing_employee_reviewers(): void
    {
        User::factory()->create(['role' => 'admin']);
        $employee = $this->employee();
        $wfh = WfhRequest::create([
            'employee_id' => $employee->id, 'request_type' => 'Work From Home', 'date_from' => '2026-12-10', 'date_to' => '2026-12-10',
            'start_time' => '08:00:00', 'end_time' => '17:00:00', 'reason' => 'Historical decision', 'status' => 'approved', 'approver_id' => $employee->id,
        ]);
        $attendance = Attendance::create(['employee_id' => $employee->id, 'date' => '2026-12-10', 'time_in' => '08:00:00', 'status' => 'present']);
        $correction = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'attendance_id' => $attendance->id, 'reason' => 'Historical correction',
            'status' => 'approved', 'approver_id' => $employee->id,
        ]);
        $report = AccomplishmentReport::create([
            'employee_id' => $employee->id, 'date' => '2026-12-10', 'summary' => 'Historical work', 'status' => 'reviewed', 'reviewed_by' => $employee->id,
        ]);
        $migration = require database_path('migrations/2026_12_10_115518_add_reviewer_accounts_to_approval_tables.php');

        $migration->down();
        $migration->up();

        $this->assertSame($employee->user_id, $wfh->fresh()->approverUser->id);
        $this->assertSame($employee->user_id, $correction->fresh()->reviewed_by_user_id);
        $this->assertSame($employee->user_id, $report->fresh()->reviewerUser->id);
    }

    private function employee(): Employee
    {
        $department = Department::create(['name' => 'Engineering']);
        $user = User::factory()->create(['role' => 'employee', 'department_id' => $department->id]);

        return app(EmployeeProfileProvisioner::class)->ensure($user);
    }
}
