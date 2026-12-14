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

class Area extends Model implements Auditable
{
    use AuditableTrait, HasFactory, PreventsDeletionWhenReferenced, SoftDeletes;

    protected $fillable = [
        'name',
    ];

    public function feeders(): HasMany
    {
        return $this->hasMany(Feeder::class);
    }

    public function changeMeterRequests(): HasMany
    {
        return $this->hasMany(ChangeMeterRequest::class);
    }

    protected function deletionReferences(): array
    {
        return [
            'feeders' => 'Feeder',
            'changeMeterRequests' => 'Change Meter Request',
        ];
    }
}
