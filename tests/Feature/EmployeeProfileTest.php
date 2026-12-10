<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\WfhRequest;
use App\View\Components\ScheduleDatePicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EmployeeProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_list_edit_action_opens_the_edit_form(): void
    {
        [, $employee] = $this->createEmployeeAccount();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('employees.index'))
            ->assertSee('href="'.route('employees.profile', $employee).'#edit-profile"', false)
            ->assertSee('href="'.route('admin.users').'#add-user"', false);
        $this->get(route('employees.profile', $employee))->assertSee('id="edit-profile"', false);
    }

    public function test_admin_can_deactivate_an_employee_and_preserve_their_history(): void
    {
        [$user, $employee] = $this->createEmployeeAccount();
        $admin = User::factory()->create(['role' => 'admin']);
        $wfhRequest = $employee->wfhRequests()->create([
            'request_type' => 'Work From Home', 'date_from' => '2026-12-09', 'date_to' => '2026-12-09',
            'start_time' => '08:00', 'end_time' => '17:00', 'reason' => 'Complete work.', 'status' => 'approved',
        ]);

        $this->actingAs($admin)->patch(route('employees.deactivate', $employee))
            ->assertRedirect(route('employees.index'))->assertSessionHas('success');

        $this->assertSame('inactive', $employee->fresh()->status);
        $this->assertFalse($user->fresh()->is_active);
        $this->assertModelExists($employee);
        $this->assertModelExists($wfhRequest);
        $this->assertDatabaseHas('audit_logs', ['event' => 'employee.deactivated', 'auditable_id' => $employee->id]);

        $this->patch(route('employees.deactivate', $employee))->assertRedirect(route('employees.index'));
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_admin_cannot_deactivate_their_own_employee_record(): void
    {
        [$user, $employee] = $this->createEmployeeAccount();
        $user->update(['role' => 'admin']);

        $this->actingAs($user)->patch(route('employees.deactivate', $employee))->assertForbidden();

        $this->assertTrue($user->fresh()->is_active);
        $this->assertSame('active', $employee->fresh()->status);
    }

    #[TestWith(['employee'])]
    #[TestWith(['supervisor'])]
    public function test_only_admin_can_deactivate_employee_accounts(string $role): void
    {
        [$user, $employee] = $this->createEmployeeAccount();
        $user->update(['role' => $role]);

        $this->actingAs($user)->patch(route('employees.deactivate', $employee))->assertForbidden();

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_a_deactivated_employee_cannot_continue_an_existing_signed_in_session(): void
    {
        [$user] = $this->createEmployeeAccount();
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_workspace_header_shows_the_signed_in_employees_saved_photo(): void
    {
        [$user, $employee] = $this->createEmployeeAccount();
        $employee->update(['photo' => 'photos/employee-avatar.png']);

        $this->actingAs($user)->get(route('accomplishments.reports'))
            ->assertSee('src="'.asset('storage/photos/employee-avatar.png').'"', false)
            ->assertSee('alt="Mia Santos"', false);
    }

    public function test_employee_list_loads_employee_emails_in_one_query(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $department = Department::create(['name' => 'Operations']);
        $emails = [];

        for ($index = 1; $index <= 3; $index++) {
            $user = User::factory()->create();
            $emails[] = $user->email;
            Employee::create([
                'user_id' => $user->id,
                'department_id' => $department->id,
                'employee_number' => 'PERF-'.$index,
                'first_name' => 'Employee',
                'last_name' => (string) $index,
                'position' => 'Staff',
                'date_hired' => '2025-01-01',
                'status' => 'active',
            ]);
        }

        DB::enableQueryLog();

        try {
            $this->actingAs($admin)->get(route('employees.index'))->assertOk()->assertSee($emails);
            $userQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'from "users"'));
            $this->assertSame(1, $userQueries->count());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function test_profile_date_picker_does_not_link_to_the_work_schedule(): void
    {
        [$user] = $this->createEmployeeAccount();

        $this->actingAs($user)
            ->get(route('my-profile'))
            ->assertOk()
            ->assertDontSee('window.location.href');
    }

    public function test_date_picker_normalizes_a_datetime_value_to_a_date(): void
    {
        $datePicker = new ScheduleDatePicker('date_of_birth', '2005-06-02 00:00:00');
        $view = $datePicker->render();

        $this->assertSame('2005-06-02', $view->getData()['selectedDate']);
    }

    public function test_profile_shows_todays_single_day_wfh_request_in_the_afternoon(): void
    {
        $this->travelTo('2026-12-08 16:30:00');
        [$user, $employee] = $this->createEmployeeAccount();
        WfhRequest::create([
            'employee_id' => $employee->id,
            'request_type' => 'Work From Home',
            'date_from' => '2026-12-08',
            'date_to' => '2026-12-08',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'reason' => 'Complete the scheduled work.',
            'status' => 'approved',
        ]);

        $this->actingAs($user)->get(route('my-profile'))
            ->assertOk()
            ->assertSee('Approved WFH')
            ->assertDontSee('No approved WFH request for today.');
    }

    public function test_employee_can_update_their_profile_with_a_photo(): void
    {
        Storage::fake('public');
        [$user, $employee] = $this->createEmployeeAccount();
        $photo = UploadedFile::fake()->createWithContent(
            'profile.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9J4J4AAAAASUVORK5CYII=')
        );

        $this->actingAs($user)
            ->patch(route('my-profile.update'), [
                'first_name' => 'Mia',
                'last_name' => 'Santos',
                'photo' => $photo,
            ])
            ->assertRedirect(route('my-profile'))
            ->assertSessionHas('profile_success');

        $updatedEmployee = $employee->fresh();

        $this->assertSame('Mia', $updatedEmployee->first_name);
        $this->assertNotNull($updatedEmployee->photo);
        Storage::disk('public')->assertExists($updatedEmployee->photo);
    }

    public function test_employee_cannot_view_or_update_another_employees_profile(): void
    {
        [$user, $employee] = $this->createEmployeeAccount();
        $otherUser = User::factory()->create(['role' => 'employee', 'department_id' => $employee->department_id]);
        $otherEmployee = Employee::create([
            'user_id' => $otherUser->id,
            'employee_number' => 'EMP-0002',
            'first_name' => 'Noah',
            'last_name' => 'Reyes',
            'department_id' => $employee->department_id,
            'position' => 'Engineer',
            'date_hired' => '2025-01-01',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('employees.profile', $otherEmployee))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('employees.profile', $otherEmployee), [
                'first_name' => 'Changed',
                'last_name' => 'Reyes',
            ])
            ->assertForbidden();

        $this->assertSame('Noah', $otherEmployee->fresh()->first_name);
    }

    public function test_admin_can_manage_an_employee_profile(): void
    {
        [, $employee] = $this->createEmployeeAccount();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('employees.profile', $employee), [
                'first_name' => 'Amelia',
                'last_name' => 'Santos',
            ])
            ->assertRedirect(route('employees.profile', $employee));

        $this->assertSame('Amelia', $employee->fresh()->first_name);
    }

    /** @return array{0: User, 1: Employee} */
    private function createEmployeeAccount(): array
    {
        $department = Department::create(['name' => 'Engineering']);
        $user = User::factory()->create(['role' => 'employee', 'department_id' => $department->id]);
        $employee = Employee::create([
            'user_id' => $user->id,
            'employee_number' => 'EMP-0001',
            'first_name' => 'Mia',
            'last_name' => 'Santos',
            'department_id' => $department->id,
            'position' => 'Engineer',
            'date_hired' => '2025-01-01',
            'status' => 'active',
        ]);

        return [$user, $employee];
    }
}
