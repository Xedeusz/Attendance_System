<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->foreignId('time_in_branch_id')->nullable()->after('branch_id')->constrained('branches')->restrictOnDelete();
            $table->foreignId('time_out_branch_id')->nullable()->after('time_in_branch_id')->constrained('branches')->restrictOnDelete();
        });
        Schema::table('attendance_capture_sessions', function (Blueprint $table) {
            $table->char('geofence_hash', 64)->nullable()->after('branch_snapshot');
        });

        foreach (['time_in', 'time_out'] as $type) {
            DB::table('attendance_records')->update([
                $type.'_branch_id' => DB::raw(
                    '(SELECT branch_id FROM attendance_events WHERE attendance_events.attendance_record_id = attendance_records.id'
                    ." AND attendance_events.event_type = '{$type}' AND attendance_events.review_status <> 'rejected' ORDER BY attendance_events.id LIMIT 1)"
                ),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('attendance_capture_sessions', fn (Blueprint $table) => $table->dropColumn('geofence_hash'));
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('time_out_branch_id');
            $table->dropConstrainedForeignId('time_in_branch_id');
        });
    }
};
