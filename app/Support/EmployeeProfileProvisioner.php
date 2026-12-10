<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;

class EmployeeProfileProvisioner
{
    public function ensure(User $user): ?Employee
    {
        if (! in_array($user->role, ['employee', 'supervisor'], true) || ! $user->department_id) {
            return null;
        }

        $schedule = WorkSchedule::query()->firstOrCreate(
            ['name' => 'Flexible 8-5'],
            ['time_in' => '08:00', 'time_out' => '17:00'],
        );

        $parts = preg_split('/\s+/', trim($user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $firstName = array_shift($parts) ?: 'Employee';
        $lastName = $parts !== [] ? array_pop($parts) : $firstName;
        $employeeStatus = $user->is_active === false ? 'inactive' : 'active';

        $employee = Employee::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'employee_number' => 'EMP-AUTO-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'department_id' => $user->department_id,
                'position' => ucfirst($user->role),
                'work_schedule_id' => $schedule->id,
                'date_hired' => $user->created_at?->toDateString() ?? today()->toDateString(),
                'status' => $employeeStatus,
            ],
        );

        if ((int) $employee->department_id !== (int) $user->department_id || $employee->status !== $employeeStatus) {
            $employee->update(['department_id' => $user->department_id, 'status' => $employeeStatus]);
        }

        return $employee;
    }
}
