<?php

namespace App\Models;

use App\Models\Concerns\PreventsDeletionWhenReferenced;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A change meter crew member. user_id links the contractor's login (one login per contractor).
 */
class ChangeMeterRequestContractor extends Model implements Auditable
{
    use HasFactory, PreventsDeletionWhenReferenced, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'change_meter_contractors';

    protected $fillable = [
        'first_name',
        'last_name',
        'address',
        'mobile_number',
        'user_id',
        'team_leader_id',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teamLeadContractor(): BelongsTo
    {
        return $this->belongsTo(ChangeMeterLeadContractor::class, 'team_leader_id');
    }

    /** Change meter requests where this contractor is the crew. */
    public function changeMeterRequests(): HasMany
    {
        return $this->hasMany(ChangeMeterRequest::class, 'crew');
    }

    public function getEmailAccountAttribute(): string
    {
        return $this->user?->email ?? 'No Email Account Assigned';
    }

    public function getFullNameAttribute(): string
    {
        if ($this->first_name && $this->last_name) {
            return $this->last_name.', '.$this->first_name;
        }

        return 'No Name Available';
    }

    protected function deletionReferences(): array
    {
        return ['changeMeterRequests' => 'Change Meter Request'];
    }
}
