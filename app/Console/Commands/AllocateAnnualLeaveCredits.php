<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('leave:allocate-annual {year?} {--dry-run} {--employee= : Backfill a single employee ID} {--actor= : HR user ID recorded as the authorizer}')]
#[Description('Allocate effective annual leave entitlements to active employees without duplicates')]
class AllocateAnnualLeaveCredits extends Command
{
    public function handle(LeaveBalanceService $balances): int
    {
        $year = (int) ($this->argument('year') ?: now(config('attendance.timezone'))->year);
        if ($year < 2000 || $year > 2100) {
            $this->error('Year must be between 2000 and 2100.');

            return self::FAILURE;
        }

        $actor = User::query()->whereKey($this->option('actor'))->where('role_id', Role::HR)->first()
            ?? User::query()->where('role_id', Role::HR)->orderBy('id')->first();
        if (! $actor && ! $this->option('dry-run')) {
            $this->error('Create an HR account or pass --actor=<HR user ID> so allocations have an audit authorizer.');

            return self::FAILURE;
        }

        $query = Employee::query()
            ->where('employment_status', 'active')
            ->whereDate('date_hired', '<=', sprintf('%d-12-31', $year))
            ->when($this->option('employee'), fn ($builder, $id) => $builder->whereKey($id))
            ->orderBy('id');

        if ($this->option('employee') && ! (clone $query)->exists()) {
            $this->error('No active employee matches that ID.');

            return self::FAILURE;
        }

        $allocated = 0;
        $skipped = 0;
        $review = 0;
        $apply = ! $this->option('dry-run');
        $query->chunkById(100, function ($employees) use ($actor, $balances, $year, $apply, &$allocated, &$skipped, &$review): void {
            foreach ($employees as $employee) {
                $outcome = $balances->allocateAnnual($employee, $actor, $year, $apply);
                $allocated += $outcome['allocated'];
                $skipped += $outcome['skipped'];
                $review += $outcome['review'];
            }
        });

        $mode = $apply ? 'allocated' : 'would be allocated';
        $this->info("{$allocated} entitlements {$mode}; {$skipped} duplicates skipped; {$review} existing balances left for HR review.");
        if ($review > 0) {
            $this->line('Existing balances without an annual entitlement were not credited again. Review them with leave:reconcile-credits before adjusting.');
        }

        return self::SUCCESS;
    }
}
