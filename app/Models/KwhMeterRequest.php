<?php

namespace App\Models;

use App\Models\DataManagement\MeterType;
use App\Services\KwhMeterRequest\KwhMeterRequestControlNumberGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class KwhMeterRequest extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    /** kwh_meter_request_serial_numbers.status of a meter whose change meter request is done. */
    public const ASSIGNMENT_LIQUIDATED = 1;

    /** Columns cleared when a liquidation is disapproved, so the requester can liquidate again. */
    public const LIQUIDATION_RESET = [
        'liquidated_at' => null,
        'checked_by' => null,
        'checked_at' => null,
        'audited_by' => null,
        'audited_at' => null,
        'approved_liquidation_by' => null,
        'approved_liquidation_at' => null,
        'liquidation_remarks' => null,
    ];

    protected $fillable = [
        'user_id',
        'meter_code_id',
        'quantity',
        'purpose',
        'approved_by',
        'is_liquidated',
        'liquidated_at',
        'checked_by',
        'checked_at',
        'approved_liquidation_by',
        'approved_liquidation_at',
        'liquidation_remarks',
        'created_by',
        'updated_by',
        'audited_by',
        'audited_at',
        'seriv_number',
    ];

    protected $casts = [
        'is_liquidated' => 'boolean',
        'approved_at' => 'datetime',
        'disapproved_at' => 'datetime',
        'liquidated_at' => 'datetime',
        'checked_at' => 'datetime',
        'audited_at' => 'datetime',
        'approved_liquidation_at' => 'datetime',
    ];

    /**
     * Every new request gets the next control number of its year, e.g. "MR-26-00001".
     * control_no is not fillable, so a form can never set or change it.
     */
    protected static function booted(): void
    {
        static::creating(function (KwhMeterRequest $kwhMeterRequest) {
            if ($kwhMeterRequest->control_no !== null) {
                return;
            }

            if ($kwhMeterRequest->created_at === null) {
                $kwhMeterRequest->setCreatedAt($kwhMeterRequest->freshTimestamp());
            }

            $kwhMeterRequest->control_no = app(KwhMeterRequestControlNumberGenerator::class)->next($kwhMeterRequest->created_at);
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function meterType()
    {
        return $this->belongsTo(MeterType::class, 'meter_code_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function auditedBy()
    {
        return $this->belongsTo(User::class, 'audited_by');
    }

    public function checkedBy()
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function liquidatedBy()
    {
        return $this->belongsTo(User::class, 'approved_liquidation_by');
    }

    public function kwhMeterRequestSerialNumbers()
    {
        return $this->hasMany(KwhMeterRequestSerialNumber::class, 'kwh_meter_request_id');
    }

    /** Assignments that still hold their meter (not returned to stock). */
    public function activeMeterAssignments()
    {
        return $this->kwhMeterRequestSerialNumbers()->active();
    }

    public function changeMeterRequests()
    {
        return $this->hasMany(ChangeMeterRequest::class, 'kwh_meter_request_id');
    }

    public function assignedMeters()
    {
        return $this->hasManyThrough(Meter::class, KwhMeterRequestSerialNumber::class, 'kwh_meter_request_id', 'id', 'id', 'meter_id');
    }

    /** Unliquidated requests of one requester, optionally leaving out one request (the one being edited). */
    public function scopeOpenFor(Builder $query, int $userId, ?int $exceptKwhMeterRequestId = null): Builder
    {
        return $query->where('user_id', $userId)
            ->where('is_liquidated', false)
            ->when($exceptKwhMeterRequestId, fn (Builder $query) => $query->whereKeyNot($exceptKwhMeterRequestId));
    }

    /** Still waiting for its approver: the only time the request itself may be edited. */
    public function isWaitingForApproval(): bool
    {
        return $this->approved_at === null && $this->disapproved_at === null && ! $this->is_liquidated;
    }

    public function isLiquidationReady(): bool
    {
        return $this->approved_at !== null
            && ! $this->is_liquidated
            && $this->getLiquidationProgress()['progress_percentage'] >= 100;
    }

    /** Status shown on the list and view pages: ['label' => ..., 'tone' => success|warning|info|danger|neutral]. */
    public function statusLabel(): array
    {
        return match (true) {
            $this->is_liquidated && $this->seriv_number !== null => ['label' => 'Liquidated', 'tone' => 'success'],
            $this->is_liquidated => ['label' => 'Partially Liquidated', 'tone' => 'warning'],
            $this->approved_at !== null => ['label' => 'Approved', 'tone' => 'info'],
            $this->disapproved_at !== null => ['label' => 'Disapproved', 'tone' => 'danger'],
            default => ['label' => 'Pending', 'tone' => 'neutral'],
        };
    }

    /** Meters still to be assigned through change meter requests (used by the Change Meter Request form). */
    public function getRemainingQuantityAttribute()
    {
        $assignedCount = $this->kwhMeterRequestSerialNumbers()
            ->whereNull('deleted_at')
            ->active()
            ->where(function ($query) {
                $query->whereNotNull('change_meter_request_id')
                    ->where(function ($query) {
                        $query->where(function ($query) {
                            $query->where('status', 1)
                                ->where('action_status', true);
                        })->orWhere(function ($query) {
                            $query->where('status', 0)
                                ->whereNull('action_status');
                        });
                    });
            })
            ->count();

        return $this->quantity - $assignedCount;
    }

    /** Uses the loaded meter assignments when the list eager-loaded them, so it costs no extra query. */
    public function getLiquidationProgress(): array
    {
        $assignments = $this->relationLoaded('kwhMeterRequestSerialNumbers')
            ? $this->kwhMeterRequestSerialNumbers
            : $this->kwhMeterRequestSerialNumbers()->get();

        // A meter returned to stock is accounted for, like a liquidated one.
        $liquidatedCount = $assignments
            ->filter(fn (KwhMeterRequestSerialNumber $assignment) => $assignment->isReturned() || (int) $assignment->status === self::ASSIGNMENT_LIQUIDATED)
            ->count();
        $unliquidatedCount = $assignments->count() - $liquidatedCount;

        return [
            'requested_quantity' => $this->quantity,
            'total_assigned' => $assignments->count(),
            'liquidated_count' => $liquidatedCount,
            'remaining_count' => max(0, $this->quantity - $liquidatedCount),
            'progress_percentage' => $this->quantity > 0 ? round(($liquidatedCount / $this->quantity) * 100, 2) : 0,
            'is_complete' => $liquidatedCount >= $this->quantity && $unliquidatedCount === 0,
        ];
    }

    /** Who may open the view page: anyone with a KWH request permission, the requester, and its approvers. */
    public function canBeViewedBy(User $user): bool
    {
        if ($user->can('kwh-meter-request-list') || $user->can('kwh-meter-request-create')
            || $user->can('kwh-meter-request-edit') || $user->can('kwh-meter-request-delete')) {
            return true;
        }

        return in_array($user->id, array_map('intval', array_filter([
            $this->user_id,
            $this->approved_by,
            $this->checked_by,
            $this->audited_by,
            $this->approved_liquidation_by,
        ])), true);
    }
}
