<?php

namespace Tests\Feature;

use App\Models\AccountInvitation;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveBalanceTransaction;
use App\Models\LeaveEntitlement;
use App\Models\LeaveType;
use Database\Seeders\LeaveCreditPolicySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AttendanceData;
use Tests\Support\Phase3Data;
use Tests\TestCase;

class EmployeeLeaveAllocationTest extends TestCase
{
    use AttendanceData, Phase3Data, RefreshDatabase;

    public function test_new_employee_receives_initial_annual_credits_for_the_current_period(): void
    {
        $this->seed(LeaveCreditPolicySeeder::class);
        $hr = $this->hr();

        $this->actingAs($hr)
            ->post(route('hr.employees.store'), $this->employeeData())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $employee = Employee::sole();
        foreach (['VACATION' => '15.00', 'SICK' => '15.00', 'BIRTHDAY' => '1.00'] as $code => $days) {
            $balance = $this->balance($employee, $code);
            $this->assertNotNull($balance, $code.' balance was not created.');
            $this->assertSame($days, $balance->available_days);
            $this->assertSame($this->period(), $balance->policy_period);
            $this->assertSame($employee->id, $balance->employee_id);
            $this->assertDatabaseHas('leave_balance_transactions', [
                'employee_leave_balance_id' => $balance->id,
                'transaction_type' => 'annual_allocation',
                'authorized_by_user_id' => $hr->id,
            ]);
        }

        $this->assertSame(3, LeaveEntitlement::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'employee.leave_credits_allocated', 'subject_id' => $employee->id]);
    }

    public function test_retrying_the_allocation_does_not_duplicate_credits_or_ledger_entries(): void
    {
        $this->seed(LeaveCreditPolicySeeder::class);
        $hr = $this->hr();
        $this->actingAs($hr)->post(route('hr.employees.store'), $this->employeeData())->assertSessionHasNoErrors();
        $employee = Employee::sole();

        $this->artisan('leave:allocate-annual', ['year' => $this->period(), '--actor' => $hr->id])->assertSuccessful();
        $this->artisan('leave:allocate-annual', ['year' => $this->period(), '--actor' => $hr->id, '--employee' => $employee->id])->assertSuccessful();

        $this->assertSame(3, LeaveEntitlement::count());
        $this->assertSame(3, LeaveBalanceTransaction::count());
        $this->assertSame(3, EmployeeLeaveBalance::count());
        $this->assertSame('15.00', $this->balance($employee, 'VACATION')->available_days);
        $this->assertSame('15.00', $this->balance($employee, 'SICK')->available_days);
        $this->assertSame('1.00', $this->balance($employee, 'BIRTHDAY')->available_days);
    }

    public function test_active_employee_creation_rolls_back_when_required_annual_policies_are_missing(): void
    {
        $this->assertSame(0, LeaveType::count());
        $hr = $this->hr();
        $data = $this->employeeData();

        $this->actingAs($hr)
            ->from(route('hr.employees.create'))
            ->post(route('hr.employees.store'), $data)
            ->assertRedirect(route('hr.employees.create'))
            ->assertSessionHasErrors([
                'leave_policy' => 'Employee creation could not be completed because required annual leave policies are missing or invalid: Vacation Leave, Sick Leave, Birthday Leave. Please configure the required leave policies before continuing.',
            ])
            ->assertSessionHasInput('employee_number', $data['employee_number']);

        $this->assertDatabaseCount('employees', 0);
        $this->assertDatabaseMissing('users', ['email' => $data['work_email']]);
        $this->assertSame(0, AccountInvitation::count());
        $this->assertSame(0, EmployeeLeaveBalance::count());
        $this->assertSame(0, LeaveEntitlement::count());
        $this->assertSame(0, LeaveBalanceTransaction::count());
    }

    public function test_event_based_maternity_and_paternity_credits_are_never_allocated_automatically(): void
    {
        $this->seed(LeaveCreditPolicySeeder::class);
        $this->actingAs($this->hr())->post(route('hr.employees.store'), $this->employeeData())->assertSessionHasNoErrors();
        $employee = Employee::sole();

        foreach (['MATERNITY', 'PATERNITY'] as $code) {
            $type = LeaveType::where('code', $code)->sole();
            $this->assertNull($this->balance($employee, $code));
            $this->assertSame(0, LeaveEntitlement::where('leave_type_id', $type->id)->count());
            $this->assertFalse($type->policies()->where('allocation_basis', 'annual')->exists());
        }
    }

    public function test_backfill_credits_missing_employees_and_preserves_existing_balances(): void
    {
        $this->seed(LeaveCreditPolicySeeder::class);
        $hr = $this->hr();
        $employee = $this->attendee();
        $vacation = LeaveType::where('code', 'VACATION')->sole();
        $legacy = EmployeeLeaveBalance::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => $vacation->id,
            'policy_period' => $this->period(),
            'available_days' => 7,
        ]);
        LeaveBalanceTransaction::factory()->create([
            'employee_leave_balance_id' => $legacy->id,
            'authorized_by_user_id' => $hr->id,
            'transaction_type' => 'hr_adjustment',
            'amount' => 7,
        ]);

        $this->artisan('leave:allocate-annual', ['year' => $this->period(), '--actor' => $hr->id])->assertSuccessful();
        $this->artisan('leave:allocate-annual', ['year' => $this->period(), '--actor' => $hr->id])->assertSuccessful();

        $this->assertSame('7.00', $legacy->fresh()->available_days);
        $this->assertSame(0, LeaveEntitlement::where('leave_type_id', $vacation->id)->count());
        $this->assertSame(1, LeaveBalanceTransaction::where('employee_leave_balance_id', $legacy->id)->count());
        $this->assertSame('15.00', $this->balance($employee, 'SICK')->available_days);
        $this->assertSame('1.00', $this->balance($employee, 'BIRTHDAY')->available_days);
        $this->assertSame(2, LeaveEntitlement::count());
    }

    public function test_inactive_employees_receive_no_automatic_credits(): void
    {
        $this->seed(LeaveCreditPolicySeeder::class);

        $this->actingAs($this->hr())
            ->post(route('hr.employees.store'), $this->employeeData(['employment_status' => 'inactive']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('employees', 1);
        $this->assertSame(0, EmployeeLeaveBalance::count());
        $this->assertSame(0, LeaveEntitlement::count());
    }

    public function test_new_employee_sees_initial_credits_on_their_leave_pages_immediately(): void
    {
        $this->seed(LeaveCreditPolicySeeder::class);
        $this->actingAs($this->hr())->post(route('hr.employees.store'), $this->employeeData())->assertSessionHasNoErrors();
        $employee = Employee::sole();
        $employee->user->forceFill(['account_status' => 'active', 'email_verified_at' => now()])->save();

        $this->flushSession();
        $this->actingAs($employee->user->fresh())
            ->get(route('employee.leave.index'))
            ->assertOk()
            ->assertSee('Vacation Leave')
            ->assertSee('Sick Leave')
            ->assertSee('Birthday Leave')
            ->assertSee('class="text-2xl font-bold text-slate-900">15</span>', false)
            ->assertSee('class="text-2xl font-bold text-slate-900">1</span>', false)
            ->assertDontSee('No leave credits configured');

        $this->get(route('employee.leave.create'))
            ->assertOk()
            ->assertSee('15 days available')
            ->assertSee('1 day available');
    }

    private function period(): string
    {
        return (string) now(config('attendance.timezone'))->format('Y');
    }

    private function balance(Employee $employee, string $code, ?string $period = null): ?EmployeeLeaveBalance
    {
        $type = LeaveType::where('code', $code)->first();

        return $type ? EmployeeLeaveBalance::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $type->id)
            ->where('policy_period', $period ?? $this->period())
            ->first() : null;
    }
}
