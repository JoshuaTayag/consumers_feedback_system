<?php

namespace App\Models;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\Municipality;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class ChangeMeterRequestSlip extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    public const STATUS_PENDING = 1;

    public const STATUS_ACCEPTED = 2;

    public const STATUS_REJECTED = 3;

    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'contact_no',
        'account_number',
        'meter_no',
        'reading',
        'reason_for_change_meter',
        'landmark',
        'change_meter_request_id',
        'municipality_id',
        'barangay_id',
        'requested_by',
        'sitio',
        'control_no',
        'rejection_remarks',
        'created_by',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function changeMeterRequest(): BelongsTo
    {
        return $this->belongsTo(ChangeMeterRequest::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Only pending slips not yet turned into a change meter request can be edited, rejected or deleted. */
    public function canBeChanged(): bool
    {
        return $this->isPending() && $this->change_meter_request_id === null;
    }

    public function getCompleteNameAttribute(): string
    {
        return $this->first_name.' '.($this->middle_name ? $this->middle_name.' ' : '').$this->last_name;
    }

    public function getCreatedNameAttribute(): ?string
    {
        return $this->displayNameOf($this->createdBy);
    }

    public function getRejectedNameAttribute(): ?string
    {
        return $this->displayNameOf($this->rejectedBy);
    }

    public function getAddressAttribute(): string
    {
        if (! $this->municipality_id || ! $this->barangay_id) {
            return 'No Address Available';
        }

        $addressParts = array_filter([
            $this->sitio ? strtoupper($this->sitio) : null,
            $this->barangay ? 'Brgy. '.$this->barangay->barangay_name : null,
            $this->municipality?->municipality_name,
        ]);

        return implode(', ', $addressParts);
    }

    private function displayNameOf(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        return $user->employee ? $user->employee->full_name : $user->name;
    }
}
