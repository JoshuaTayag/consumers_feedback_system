<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class ChangeMeterRequest extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    // status column: null = pending (not yet acted), see also config('constants.action_status_change_meter')
    public const STATUS_ACTED_NOT_COMPLETED = 1;

    public const STATUS_ACTED_COMPLETED = 2;

    public const STATUS_DISPATCHED = 3;

    /**
     * Requests still waiting for the crew: pending (status null) or dispatched.
     */
    public function scopeNotYetActed($query)
    {
        return $query->where(fn ($statusQuery) => $statusQuery->whereNull('status')->orWhere('status', self::STATUS_DISPATCHED));
    }

    // status is not cast, so the mobile API keeps returning it exactly as before; compare with (int).

    /**
     * Only pending requests (not yet dispatched) without an assigned meter can be edited.
     */
    public function isEditable(): bool
    {
        return $this->status === null && $this->new_meter_no === null;
    }

    public function isPending(): bool
    {
        return $this->status === null;
    }

    public function isDispatched(): bool
    {
        return (int) $this->status === self::STATUS_DISPATCHED;
    }

    public function isCompleted(): bool
    {
        return (int) $this->status === self::STATUS_ACTED_COMPLETED;
    }

    /**
     * Pending, dispatched or acted-not-completed requests can be posted.
     * A completed one must be reset first.
     */
    public function canBePosted(): bool
    {
        return ! $this->isCompleted();
    }

    public function canBeArchived(): bool
    {
        return ! $this->isCompleted();
    }

    public function canResetStatus(): bool
    {
        return $this->isCompleted();
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Name of the user who created the request (their employee name when they have one).
     * Eager-load createdBy.employee when listing many requests.
     */
    public function getCreatedNameAttribute(): ?string
    {
        $creator = $this->createdBy;
        $employee = $creator?->employee;

        if ($employee) {
            return $employee->prefix.' '.$employee->first_name.' '.substr($employee->middle_name, 0, 1).'.'.' '.$employee->last_name.' '.$employee->suffix;
        }

        return $creator?->name;
    }

    /**
     * Request counts per status for the list page cards: total, today, yesterday and older.
     *
     * @return array<string, array<string, int>>
     */
    public static function statusCounts(): array
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $statusKeys = [
            self::STATUS_ACTED_NOT_COMPLETED => 'acted_not_completed',
            self::STATUS_ACTED_COMPLETED => 'acted_completed',
            self::STATUS_DISPATCHED => 'dispatched',
        ];

        $statusCounts = [];
        foreach (['total', 'today', 'yesterday', 'old_transactions'] as $period) {
            $statusCounts[$period] = array_fill_keys(['unacted', ...array_values($statusKeys)], 0);
        }

        $countsPerStatus = self::query()
            ->selectRaw('status')
            ->selectRaw('COUNT(*) AS total_count')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS today_count', [$today])
            ->selectRaw('SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) AS yesterday_count', [$yesterday, $today])
            ->selectRaw('SUM(CASE WHEN created_at < ? THEN 1 ELSE 0 END) AS old_count', [$yesterday])
            ->groupBy('status')
            ->get();

        foreach ($countsPerStatus as $statusCount) {
            $statusKey = $statusCount->status === null ? 'unacted' : ($statusKeys[(int) $statusCount->status] ?? null);

            if ($statusKey === null) {
                continue;
            }

            $statusCounts['total'][$statusKey] = (int) $statusCount->total_count;
            $statusCounts['today'][$statusKey] = (int) $statusCount->today_count;
            $statusCounts['yesterday'][$statusKey] = (int) $statusCount->yesterday_count;
            $statusCounts['old_transactions'][$statusKey] = (int) $statusCount->old_count;
        }

        return $statusCounts;
    }

    public function getCrewFullNameAttribute()
    {
        if ($this->changeMeterRequestCrew) {
            return $this->changeMeterRequestCrew->first_name.' '.$this->changeMeterRequestCrew->last_name;
        }

        return 'No Crew Assigned';
    }

    public function getAddressAttribute()
    {
        if ($this->municipality_id && $this->barangay_id) {
            $parts = array_filter([
                $this->sitio ? strtoupper($this->sitio) : null,
                'BRGY. '.$this->barangay->barangay_name,
                $this->municipality->municipality_name,
            ]);

            return implode(', ', $parts);
        }

        return 'No Address Available';
    }

    public function getFullNameAttribute()
    {
        if ($this->last_name && $this->first_name) {
            return $this->last_name.', '.$this->first_name.' '.substr($this->middle_name, 0, 1).'.';
        }

        return 'No Name Available';
    }

    public function area()
    {
        return $this->belongsTo(\App\Models\DataManagement\Area::class, 'area_id');
    }

    public function feeder()
    {
        return $this->belongsTo(\App\Models\DataManagement\Feeder::class, 'feeder_id');
    }

    public function municipality()
    {
        return $this->belongsTo('App\Models\DataManagement\Municipality', 'municipality_id', 'id');
    }

    public function barangay()
    {
        return $this->belongsTo('App\Models\DataManagement\Barangay', 'barangay_id', 'id');
    }

    public function cmr_fees()
    {
        return $this->hasMany('App\Models\ChangeMeterRequestFees', 'cm_control_no', 'id');
    }

    public function postedMeterHistory()
    {
        return $this->hasOne('App\Models\ChangeMeterRequestPostingHistory', 'sco_no', 'control_no');
    }

    public function changeMeterRequestTransaction()
    {
        return $this->hasOne('App\Models\ChangeMeterRequestTransaction', 'change_meter_id', 'id');
    }

    public function changeMeterRequestCrew()
    {
        return $this->hasOne('App\Models\ChangeMeterRequestContractor', 'id', 'crew');
    }

    public function assignedMeter()
    {
        return $this->hasOne('App\Models\Meter', 'control_no', 'control_no');
    }

    // Add signature relationships
    public function signatures()
    {
        return $this->hasMany(ChangeMeterSignature::class);
    }

    public function customerSignature()
    {
        return $this->hasOne(ChangeMeterSignature::class)->where('signature_type', 'customer');
    }

    public function contractorSignature()
    {
        return $this->hasOne(ChangeMeterSignature::class)->where('signature_type', 'contractor');
    }

    // Signature helper methods
    public function hasCustomerSignature()
    {
        return $this->customerSignature()->exists();
    }

    public function hasRequiredSignatures($requireCustomer = true, $requireContractor = false)
    {
        $hasCustomer = $requireCustomer ? $this->hasCustomerSignature() : true;
        $hasContractor = $requireContractor ? $this->hasContractorSignature() : true;

        return $hasCustomer && $hasContractor;
    }

    public function kwhMeterRequest()
    {
        return $this->belongsTo(KwhMeterRequest::class, 'kwh_meter_request_id', 'id');
    }

    public function kwhMeterRequestSerialNumbers()
    {
        return $this->hasMany(KwhMeterRequestSerialNumber::class, 'change_meter_request_id', 'id');
    }

    public function damageCause()
    {
        return $this->belongsTo('App\Models\DataManagement\KwhMeterDamageCauseType', 'damage_cause', 'id');
    }

    public function changeMeterRequestSlips()
    {
        return $this->hasOne(ChangeMeterRequestSlip::class, 'change_meter_request_id', 'id');
    }

    protected $fillable = [
        'control_no', 'first_name', 'middle_name', 'last_name', 'contact_no',
        'area_id', 'municipality_id', 'barangay_id', 'sitio', 'account_number',
        'care_of', 'feeder_id', 'membership_or', 'consumer_type', 'old_meter_no',
        'meter_or_number', 'meter_or_date', 'new_meter_no', 'type_of_meter',
        'last_reading', 'initial_reading', 'remarks', 'location', 'crew',
        'date_time_acted', 'status', 'damage_cause', 'crew_remarks', 'created_by',
        'created_at', 'process_date', 'dispatched_date', 'kwh_meter_request_id',
        'email', 'reset_status_reason',
    ];

    protected $appends = ['crew_full_name'];

    protected $casts = [
        'date_time_acted' => 'datetime',
        'dispatched_date' => 'datetime',
        'process_date' => 'datetime',
        'team_leader_id' => 'integer',
    ];
}
