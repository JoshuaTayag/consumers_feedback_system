<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class KwhMeterRequestSerialNumber extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $casts = [
        'returned_at' => 'datetime',
    ];

    /** Rows that still hold their meter. A returned row stays for the audit trail but no longer holds it. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('returned_at');
    }

    public function isReturned(): bool
    {
        return $this->returned_at !== null;
    }

    public function returnedBy()
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function kwhMeterRequest()
    {
        return $this->belongsTo(KwhMeterRequest::class, 'kwh_meter_request_id', 'id');
    }

    public function meter()
    {
        return $this->belongsTo(Meter::class, 'meter_id', 'id');
    }

    public function changeMeterRequest()
    {
        return $this->belongsTo(ChangeMeterRequest::class, 'change_meter_request_id', 'id');
    }

    /**
     * Where this meter is, for the KWH request pages: ['label' => ..., 'badge' => bootstrap class].
     * A meter may not be on a change meter request yet, or its request may have been archived.
     */
    public function assignmentStatus(): array
    {
        if ($this->isReturned()) {
            return ['label' => 'Returned to Stock', 'badge' => 'bg-secondary'];
        }

        $changeMeterRequest = $this->changeMeterRequest;

        if ($changeMeterRequest === null) {
            return $this->change_meter_request_id
                ? ['label' => 'Request Archived', 'badge' => 'bg-secondary']
                : ['label' => 'Unassigned', 'badge' => 'bg-info'];
        }

        return match ((int) $changeMeterRequest->status) {
            ChangeMeterRequest::STATUS_ACTED_COMPLETED => ['label' => 'Installed', 'badge' => 'bg-success'],
            ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED => ['label' => 'Acted-Not Completed', 'badge' => 'bg-danger'],
            default => ['label' => 'Unacted', 'badge' => 'bg-warning'],
        };
    }

    protected $fillable = [
        'meter_id',
        'kwh_meter_request_id',
        'change_meter_request_id',
        'status',
        'action_status',
        'returned_at',
        'returned_by',
        'created_at',
        'updated_at',
    ];
}
