<?php

namespace App\Models\DataManagement;

use App\Models\BarangayElectrician\ElectricianAddress;
use App\Models\Lifeline;
use App\Models\MaterialRequisitionForm;
use App\Models\Premembership;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    use HasFactory;

    public function municipalities(): HasMany
    {
        return $this->hasMany(Municipality::class);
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
}
