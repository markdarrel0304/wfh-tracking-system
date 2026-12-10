<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\EmployeeProfileProvisioner;
use Illuminate\Database\Seeder;

class MissingEmployeeProfileSeeder extends Seeder
{
    public function run(): void
    {
        $provisioner = app(EmployeeProfileProvisioner::class);

        User::query()
            ->whereIn('role', ['employee', 'supervisor'])
            ->whereNotNull('department_id')
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($provisioner): void {
                foreach ($users as $user) {
                    $provisioner->ensure($user);
                }
            });
    }
}
