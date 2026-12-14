<?php

namespace App\Models;

use App\Models\Concerns\PreventsDeletionWhenReferenced;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class ChangeMeterLeadContractor extends Model implements Auditable
{
    use HasFactory, PreventsDeletionWhenReferenced, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'change_meter_lead_contractors';

    protected $fillable = [
        'contractor_team_leader_full_name',
        'area',
        'municipality',
        'signature_path',
    ];

    public function contractors(): HasMany
    {
        return $this->hasMany(ChangeMeterRequestContractor::class, 'team_leader_id');
    }

    protected function deletionReferences(): array
    {
        return ['contractors' => 'Contractor'];
    }
}
