<?php

namespace Tests\Feature;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Branch;
use App\Models\WorkSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AttendanceData;
use Tests\TestCase;

class MultiBranchAttendanceTest extends TestCase
{
    use AttendanceData, RefreshDatabase;

    private function branchAt(float $latitude, float $longitude, string $status = 'active', int $radius = 150): Branch
    {
        return Branch::factory()->create([
            'branch_name' => 'Synthetic Branch '.$latitude,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'geofence_radius_meters' => $radius,
            'status' => $status,
        ]);
    }

    private function location(Branch $branch): array
    {
        return $this->position(['latitude' => (string) $branch->latitude, 'longitude' => (string) $branch->longitude]);
    }

    public function test_time_in_and_time_out_can_happen_at_different_active_branches_in_one_session(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-19 08:00', 'Asia/Manila'));
        $employee = $this->attendee();
        $assigned = $employee->currentAssignment->branch;
        $other = $this->branchAt(14.6080, 120.9842);
        WorkSchedule::factory()->create();

        $this->punch($this->capture($employee))->assertOk()
            ->assertJsonPath('branch', $assigned->branch_name)
            ->assertJsonPath('cross_branch', false);

        $this->travel(8)->hours();
        $this->punch($this->capture($employee, 'time_out'), $this->location($other), 180)->assertOk()
            ->assertJsonPath('branch', $other->branch_name)
            ->assertJsonPath('cross_branch', true);

        $record = AttendanceRecord::sole();
        $this->assertSame(1, AttendanceRecord::count());
        $this->assertSame('2026-11-19', $record->work_date->toDateString());
        $this->assertSame($assigned->id, $record->branch_id);
        $this->assertSame($assigned->id, $record->time_in_branch_id);
        $this->assertSame($other->id, $record->time_out_branch_id);
        $this->assertTrue($record->cross_branch);
        $this->assertSame('completed', $record->session_status);
        $this->assertSame($assigned->id, AttendanceEvent::where('event_type', 'time_in')->sole()->branch_id);
        $this->assertSame($other->id, AttendanceEvent::where('event_type', 'time_out')->sole()->branch_id);
        $this->assertSame(420, $record->computation->net_minutes);
        $this->assertSame(0, $record->computation->late_minutes);
        $this->assertSame(0, $record->computation->undertime_minutes);
        $this->assertSame($assigned->id, $employee->fresh()->currentAssignment->branch_id);
    }

    public function test_an_employee_can_time_in_at_another_active_branch_and_return_to_the_assigned_branch(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-19 08:00', 'Asia/Manila'));
        $employee = $this->attendee();
        $assigned = $employee->currentAssignment->branch;
        $other = $this->branchAt(14.6080, 120.9842);

        $this->punch($this->capture($employee), $this->location($other))->assertOk()
            ->assertJsonPath('branch', $other->branch_name);
        $this->travel(8)->hours();
        $this->punch($this->capture($employee, 'time_out'), [], 180)->assertOk()
            ->assertJsonPath('branch', $assigned->branch_name);

        $record = AttendanceRecord::sole();
        $this->assertSame($other->id, $record->time_in_branch_id);
        $this->assertSame($assigned->id, $record->time_out_branch_id);
        $this->assertSame($assigned->id, $record->branch_id);
        $this->assertTrue($record->cross_branch);
        $this->assertSame(1, AttendanceRecord::count());
    }

    public function test_locations_outside_every_eligible_geofence_are_rejected_without_recording_attendance(): void
    {
        $employee = $this->attendee();
        $this->branchAt(14.6080, 120.9842);
        $capture = $this->capture($employee);
        $far = ['latitude' => '14.7500', 'longitude' => '121.1000'];

        $this->postJson('/employee/attendance/captures/'.$capture['id'].'/location', [
            'token' => $capture['token'], ...$far, 'accuracy' => '5', 'retrieved_at' => (string) now()->valueOf(),
        ])->assertOk()->assertJsonPath('status', 'outside_geofence')->assertJsonPath('validated', false)
            ->assertJsonCount(0, 'matches')
            ->assertJsonStructure(['nearest' => ['branch_name', 'distance', 'radius']]);

        $this->punch($capture, $far)->assertUnprocessable()->assertJsonValidationErrors('location');
        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertDatabaseCount('attendance_events', 0);
    }

    public function test_inactive_or_unconfigured_branches_never_accept_attendance(): void
    {
        $employee = $this->attendee();
        $inactive = $this->branchAt(14.6080, 120.9842, 'inactive');

        $this->punch($this->capture($employee), $this->location($inactive))->assertUnprocessable()->assertJsonValidationErrors('location');
        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_a_tampered_branch_id_cannot_bypass_server_side_geofence_validation(): void
    {
        $employee = $this->attendee();
        $elsewhere = $this->branchAt(14.6080, 120.9842);
        $inactive = $this->branchAt(14.5900, 120.9842, 'inactive');

        foreach ([$elsewhere, $inactive] as $branch) {
            $this->punch($this->capture($employee), ['branch_id' => (string) $branch->id])
                ->assertUnprocessable()->assertJsonValidationErrors('location');
        }
        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertDatabaseCount('attendance_events', 0);
    }

    public function test_overlapping_geofences_offer_only_validated_branches_and_honour_the_chosen_one(): void
    {
        $employee = $this->attendee();
        $assigned = $employee->currentAssignment->branch;
        $overlapping = $this->branchAt(14.5996, 120.9842);

        $capture = $this->capture($employee);
        $this->assertCount(2, $capture['branches']);
        $this->postJson('/employee/attendance/captures/'.$capture['id'].'/location', [
            'token' => $capture['token'], ...$this->position(),
        ])->assertOk()->assertJsonPath('status', 'within_geofence')
            ->assertJsonPath('branch.branch_id', $assigned->id)
            ->assertJsonCount(2, 'matches')
            ->assertJsonPath('matches.0.branch_id', $assigned->id)
            ->assertJsonPath('matches.1.branch_id', $overlapping->id);

        $this->punch($capture, ['branch_id' => (string) $overlapping->id])->assertOk()
            ->assertJsonPath('branch', $overlapping->branch_name)
            ->assertJsonPath('branch_id', $overlapping->id);
        $this->assertSame($overlapping->id, AttendanceRecord::sole()->time_in_branch_id);
    }

    public function test_duplicate_time_out_is_prevented_after_a_cross_branch_session(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-19 08:00', 'Asia/Manila'));
        $employee = $this->attendee();
        $other = $this->branchAt(14.6080, 120.9842);
        $this->punch($this->capture($employee))->assertOk();
        $this->travel(8)->hours();
        $this->punch($this->capture($employee, 'time_out'), $this->location($other), 180)->assertOk();

        $this->postJson('/employee/attendance/captures', ['action' => 'time_out'])->assertUnprocessable();
        $this->assertSame(1, AttendanceRecord::count());
    }

    public function test_a_branch_deactivated_before_time_out_blocks_that_branch_but_not_another_valid_branch(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-19 08:00', 'Asia/Manila'));
        $employee = $this->attendee();
        $other = $this->branchAt(14.6080, 120.9842);
        $this->punch($this->capture($employee))->assertOk();
        $this->travel(8)->hours();
        $other->update(['status' => 'inactive']);

        $this->punch($this->capture($employee, 'time_out'), $this->location($other), 180)->assertUnprocessable();
        $this->assertSame(1, AttendanceEvent::count());
        $this->punch($this->capture($employee, 'time_out'), [], 180)->assertOk()
            ->assertJsonPath('branch', $employee->currentAssignment->branch->branch_name);
        $this->assertSame('completed', AttendanceRecord::sole()->session_status);
    }

    public function test_hr_monitoring_reports_and_csv_export_show_both_attendance_branches(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-19 08:00', 'Asia/Manila'));
        $employee = $this->attendee();
        $assigned = $employee->currentAssignment->branch;
        $other = $this->branchAt(14.6080, 120.9842);
        $unrelated = $this->branchAt(14.7000, 121.0000);
        WorkSchedule::factory()->create();
        $this->punch($this->capture($employee))->assertOk();
        $this->travel(8)->hours();
        $this->punch($this->capture($employee, 'time_out'), $this->location($other), 180)->assertOk();

        $this->actingAs($this->reviewer());
        $this->get('/hr/attendance')->assertOk()
            ->assertSee($assigned->branch_name)->assertSee($other->branch_name)->assertSee('Cross-Branch');
        $this->get('/hr/attendance?location_branch_id='.$other->id)->assertOk()
            ->assertViewHas('records', fn ($records) => $records->total() === 1);
        $this->get('/hr/attendance?location_branch_id='.$unrelated->id)->assertOk()
            ->assertViewHas('records', fn ($records) => $records->total() === 0);

        $csv = $this->get(route('hr.attendance-reports.export', ['from' => '2026-11-19', 'to' => '2026-11-19']))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('Time In Branch', $csv);
        $this->assertStringContainsString('Time Out Branch', $csv);
        $this->assertStringContainsString('Cross-Branch Attendance', $csv);
        $this->assertStringContainsString($assigned->branch_name, $csv);
        $this->assertStringContainsString($other->branch_name, $csv);
        $this->assertStringContainsString('Yes', $csv);

        $this->get(route('hr.attendance-reports.show', ['employee' => $employee->id, 'date' => '2026-11-19', 'from' => '2026-11-19', 'to' => '2026-11-19']))
            ->assertOk()->assertSee('Time In Branch')->assertSee($other->branch_name);
    }

    public function test_cross_branch_attendance_details_show_both_branches_and_the_shared_map(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-19 08:00', 'Asia/Manila'));
        $employee = $this->attendee();
        $assigned = $employee->currentAssignment->branch;
        $other = $this->branchAt(14.6080, 120.9842);
        $this->punch($this->capture($employee))->assertOk();
        $this->travel(8)->hours();
        $this->punch($this->capture($employee, 'time_out'), $this->location($other), 180)->assertOk();

        $response = $this->actingAs($this->reviewer())->get(route('attendance.show', AttendanceRecord::sole()))
            ->assertOk()->assertSee('Cross-Branch Attendance')->assertSee($assigned->branch_name)->assertSee($other->branch_name);

        preg_match_all('/data-map-config="([^"]+)"/', $response->getContent(), $matches);
        $this->assertCount(1, $matches[1]);
        $map = json_decode(html_entity_decode($matches[1][0], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertTrue($map['crossBranch']);
        $this->assertSame([14.5995, 120.9842], $map['events'][0]['branch']);
        $this->assertSame([14.608, 120.9842], $map['events'][1]['branch']);
        $this->assertSame(150, $map['events'][0]['radius']);
        $this->assertSame(150, $map['events'][1]['radius']);
        $this->assertSame($other->branch_name, $map['events'][1]['branchName']);
    }
}
