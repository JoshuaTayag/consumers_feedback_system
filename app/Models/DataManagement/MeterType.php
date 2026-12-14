<?php

namespace App\Models\DataManagement;

use App\Models\ChangeMeterRequest;
use App\Models\Concerns\PreventsDeletionWhenReferenced;
use App\Models\KwhMeterRequest;
use App\Models\Meter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class MeterType extends Model implements Auditable
{
    use HasFactory, PreventsDeletionWhenReferenced, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'meter_brand',
        'meter_code',
        'meter_description',
        'meter_type',
    ];

    public function kwhMeterRequests(): HasMany
    {
        return $this->hasMany(KwhMeterRequest::class, 'meter_code_id');
    }

    public function meters(): HasMany
    {
        return $this->hasMany(Meter::class, 'meter_type_id');
    }

    public function changeMeterRequests(): HasMany
    {
        return $this->hasMany(ChangeMeterRequest::class, 'type_of_meter');
    }

    protected function deletionReferences(): array
    {
        return [
            'meters' => 'Meter',
            'kwhMeterRequests' => 'kWh Meter Request',
            'changeMeterRequests' => 'Change Meter Request',
        ];
    }
}
