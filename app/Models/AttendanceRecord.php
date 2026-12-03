<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttendanceRecord extends Model
{
    protected $fillable = ['employee_id', 'branch_id', 'time_in_branch_id', 'time_out_branch_id', 'work_date', 'time_in_at', 'time_out_at', 'session_status', 'verification_status', 'review_status'];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'time_in_at' => 'datetime', 'time_out_at' => 'datetime', 'effective_time_in_at' => 'datetime', 'effective_time_out_at' => 'datetime', 'correction_version' => 'integer', 'time_in_branch_id' => 'integer', 'time_out_branch_id' => 'integer'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function timeInBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'time_in_branch_id');
    }

    public function timeOutBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'time_out_branch_id');
    }

    /** A session is cross-branch when both accepted actions occurred at different branches. */
    protected function crossBranch(): Attribute
    {
        return Attribute::get(fn (): bool => $this->time_in_branch_id !== null
            && $this->time_out_branch_id !== null
            && (int) $this->time_in_branch_id !== (int) $this->time_out_branch_id);
    }

    public function computations(): HasMany
    {
        return $this->hasMany(AttendanceComputation::class);
    }

    public function computation(): HasOne
    {
        return $this->hasOne(AttendanceComputation::class)->latestOfMany('version');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }
}
