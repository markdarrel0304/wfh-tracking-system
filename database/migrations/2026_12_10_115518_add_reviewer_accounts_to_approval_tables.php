<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['wfh_requests' => 'approver_id', 'attendance_corrections' => 'approver_id', 'accomplishment_reports' => 'reviewed_by'] as $tableName => $employeeColumn) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users');
            });

            DB::table($tableName)->whereNotNull($employeeColumn)->update([
                'reviewed_by_user_id' => DB::table('employees')->select('user_id')->whereColumn('employees.id', $tableName.'.'.$employeeColumn)->limit(1),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['wfh_requests', 'attendance_corrections', 'accomplishment_reports'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('reviewed_by_user_id');
            });
        }
    }
};
