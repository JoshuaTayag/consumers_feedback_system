<?php

namespace App\Models\DataManagement;

use App\Models\BarangayElectrician\ElectricianAddress;
use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestSlip;
use App\Models\Concerns\PreventsDeletionWhenReferenced;
use App\Models\Lifeline;
use App\Models\MaterialRequisitionForm;
use App\Models\PaymentTransaction;
use App\Models\Premembership;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Municipality extends Model implements Auditable
{
    use AuditableTrait, HasFactory, PreventsDeletionWhenReferenced, SoftDeletes;

    protected $fillable = [
        'municipality_name',
        'district_id',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function barangays(): HasMany
    {
        return $this->hasMany(Barangay::class);
    }

    public function preMemberships(): HasMany
    {
        return $this->hasMany(Premembership::class);
    }

    public function lifelines(): HasMany
    {
        return $this->hasMany(Lifeline::class);
    }

    public function materialRequisitionForms(): HasMany
    {
        return $this->hasMany(MaterialRequisitionForm::class);
    }

    public function electricianAddresses(): HasMany
    {
        return $this->hasMany(ElectricianAddress::class);
    }

    public function changeMeterRequests(): HasMany
    {
        return $this->hasMany(ChangeMeterRequest::class);
    }

    public function changeMeterRequestSlips(): HasMany
    {
        return $this->hasMany(ChangeMeterRequestSlip::class);
    }

    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    protected function deletionReferences(): array
    {
        return [
            'barangays' => 'Barangay',
            'preMemberships' => 'Pre-Membership',
            'lifelines' => 'Lifeline',
            'materialRequisitionForms' => 'Material Requisition Form',
            'electricianAddresses' => 'Electrician Address',
            'changeMeterRequests' => 'Change Meter Request',
            'changeMeterRequestSlips' => 'Change Meter Request Slip',
            'paymentTransactions' => 'Payment Transaction',
        ];
    }
}
