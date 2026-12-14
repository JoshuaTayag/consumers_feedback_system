<?php

namespace App\Models\DataManagement;

use App\Models\ChangeMeterRequest;
use App\Models\Concerns\PreventsDeletionWhenReferenced;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class KwhMeterDamageCauseType extends Model implements Auditable
{
    use AuditableTrait, HasFactory, PreventsDeletionWhenReferenced, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    /**
     * change_meter_requests.damage_cause holds the id of the damage cause type.
     */
    public function changeMeterRequests(): HasMany
    {
        return $this->hasMany(ChangeMeterRequest::class, 'damage_cause');
    }

    protected function deletionReferences(): array
    {
        return [
            'changeMeterRequests' => 'Change Meter Request',
        ];
    }
}
