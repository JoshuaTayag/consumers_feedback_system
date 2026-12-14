<?php

namespace App\Models\DataManagement;

use App\Models\ChangeMeterRequest;
use App\Models\Concerns\PreventsDeletionWhenReferenced;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Feeder extends Model implements Auditable
{
    use AuditableTrait, HasFactory, PreventsDeletionWhenReferenced, SoftDeletes;

    protected $fillable = [
        'area_id',
        'feeder_name',
        'coverage_name',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function changeMeterRequests(): HasMany
    {
        return $this->hasMany(ChangeMeterRequest::class);
    }

    protected function deletionReferences(): array
    {
        return [
            'changeMeterRequests' => 'Change Meter Request',
        ];
    }
}
