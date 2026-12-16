<?php

namespace App\Models;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Services\MaterialRequisitionForm\MerNumberGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MaterialRequisitionForm extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 0;

    public const STATUS_APPROVED = 1;

    /** Processed by CETD (MRV/SERIV assigned), waiting for the requester to liquidate. */
    public const STATUS_FOR_LIQUIDATION = 2;

    /** Liquidated by the requester, waiting for the warehouse custodian. */
    public const STATUS_LIQUIDATED = 3;

    public const STATUS_DISAPPROVED = 4;

    /** Confirmed by the warehouse custodian, waiting for the auditor. */
    public const STATUS_LIQUIDATION_CONFIRMED = 10;

    public const STATUS_LIQUIDATION_AUDITED = 11;

    /** Photo sent with the request. */
    public const IMAGE_BEFORE = 'BEFORE';

    /** Photo sent with the liquidation. */
    public const IMAGE_AFTER = 'AFTER';

    protected $fillable = [
        'project_name',
        'district_id',
        'municipality_id',
        'barangay_id',
        'sitio',
        'remarks',
        'status',
        'requested_id',
        'requested_by',
        'approved_id',
        'approved_by',
        'processed_id',
        'processed_by',
        'released_id',
        'released_by',
        'liquidated_id',
        'liquidated_by',
        'area_id',
        'substation_id',
        'feeder_id',
        'cetd_remarks',
        'date_acted',
        'date_finished',
        'linemans',
        'liquidation_remarks',
    ];

    /**
     * Every new MRF gets the next MER number of the year it is created in, e.g. "26-00001".
     * mer_number is not fillable, so a form can never set or change it.
     */
    protected static function booted(): void
    {
        static::creating(function (MaterialRequisitionForm $materialRequisitionForm) {
            if ($materialRequisitionForm->mer_number !== null) {
                return;
            }

            if ($materialRequisitionForm->created_at === null) {
                $materialRequisitionForm->setCreatedAt($materialRequisitionForm->freshTimestamp());
            }

            $materialRequisitionForm->mer_number = app(MerNumberGenerator::class)->next($materialRequisitionForm->created_at);
        });
    }

    public function isWaitingForApproval(): bool
    {
        return (int) $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return (int) $this->status === self::STATUS_APPROVED;
    }

    public function isForLiquidation(): bool
    {
        return (int) $this->status === self::STATUS_FOR_LIQUIDATION;
    }

    /** Liquidated by the requester: waiting for, or past, the liquidation approvals. */
    public function hasLiquidation(): bool
    {
        return in_array((int) $this->status, [
            self::STATUS_LIQUIDATED,
            self::STATUS_LIQUIDATION_CONFIRMED,
            self::STATUS_LIQUIDATION_AUDITED,
        ], true);
    }

    /** Label and badge tone for the MRF list. */
    public function statusLabel(): array
    {
        return match ((int) $this->status) {
            self::STATUS_PENDING => ['label' => 'Pending', 'tone' => 'neutral'],
            self::STATUS_APPROVED => ['label' => 'Approved', 'tone' => 'success'],
            self::STATUS_FOR_LIQUIDATION => ['label' => 'For Liquidation', 'tone' => 'info'],
            self::STATUS_LIQUIDATED, self::STATUS_LIQUIDATION_CONFIRMED => ['label' => 'Liquidation (Pending Approval)', 'tone' => 'primary'],
            self::STATUS_LIQUIDATION_AUDITED => ['label' => 'Liquidated', 'tone' => 'warning'],
            default => ['label' => 'Disapproved', 'tone' => 'danger'],
        };
    }

    /** Why the MRF came back to the requester: a disapproved request, or a returned liquidation. */
    public function returnReason(): ?string
    {
        return match ((int) $this->status) {
            self::STATUS_DISAPPROVED => $this->latestDisapproval?->remarks,
            self::STATUS_FOR_LIQUIDATION => $this->latestDisapproval?->remarks ?? $this->iad_remarks ?? $this->warehouse_remarks,
            default => null,
        };
    }

    public function requestTypeName(): ?string
    {
        return collect(config('constants.mer_request_type'))->firstWhere('id', (int) $this->req_type)['name'] ?? null;
    }

    public function areaName(): ?string
    {
        return collect(config('constants.area_id'))->firstWhere('id', (int) $this->area_id)['name'] ?? null;
    }

    /** MRFs counted against the requester's limit: everything not yet fully liquidated, except disapproved ones. */
    public function scopeNotYetLiquidated(Builder $query): Builder
    {
        return $query->where('status', '<', self::STATUS_LIQUIDATION_AUDITED)
            ->where('status', '!=', self::STATUS_DISAPPROVED);
    }

    /** Latest disapproval sent back to the requester (request or liquidation), with its reason. */
    public function latestDisapproval(): HasOne
    {
        return $this->hasOne(Pending::class, 'table_id')->ofMany(
            ['id' => 'max'],
            fn ($pendingQuery) => $pendingQuery
                ->where('table_name', $this->getTable())
                ->where('status', Pending::STATUS_DISAPPROVED)
        );
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialRequisitionFormItems::class);
    }

    /** MRV and SERIV numbers CETD assigned to this MRF. */
    public function references(): HasMany
    {
        return $this->hasMany(MaterialRequisitionFormLiquidation::class);
    }

    /** Photos taken before the work (sent with the request) and after it (sent with the liquidation). */
    public function images(): HasMany
    {
        return $this->hasMany(MaterialRequisitionFormLiquidationImage::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_id');
    }

    public function requestTypeAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'req_type_assignee');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audit_by');
    }

    public function getRequestedNameAttribute(): ?string
    {
        return self::displayNameOf($this->requester);
    }

    public function getApprovedNameAttribute(): ?string
    {
        return self::displayNameOf($this->approver);
    }

    public function getProcessedNameAttribute(): ?string
    {
        return self::displayNameOf($this->processor);
    }

    public function getRequestTypeAssigneeNameAttribute(): ?string
    {
        return self::displayNameOf($this->requestTypeAssignee);
    }

    /** The employee's full name (with prefix and middle initial), or the user's name when no employee is linked. */
    public static function displayNameOf(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        $employee = $user->employee;

        if (! $employee) {
            return $user->name;
        }

        $middleInitial = $employee->middle_name ? substr($employee->middle_name, 0, 1).'.' : null;

        return trim(implode(' ', array_filter([
            $employee->prefix,
            $employee->first_name,
            $middleInitial,
            $employee->last_name,
            $employee->suffix,
        ])));
    }
}
