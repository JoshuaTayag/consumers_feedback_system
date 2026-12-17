<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

/** A login. Deactivating a user soft-deletes it; activating restores it. */
class User extends Authenticatable implements Auditable, MustVerifyEmail
{
    use \OwenIt\Auditing\Auditable;
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /** Fields left out of the audit trail. */
    protected $auditExclude = [
        'password',
        'remember_token',
    ];

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function change_meter_contractor(): HasOne
    {
        return $this->hasOne(ChangeMeterRequestContractor::class, 'user_id', 'id');
    }

    public function kwhMeterRequests(): HasMany
    {
        return $this->hasMany(KwhMeterRequest::class, 'user_id', 'id');
    }

    public function scopeSearch(Builder $query, string $searchText): Builder
    {
        return $query->where(function (Builder $searchQuery) use ($searchText) {
            $searchQuery->where('name', 'like', "%{$searchText}%")
                ->orWhere('email', 'like', "%{$searchText}%");
        });
    }

    public function isActive(): bool
    {
        return ! $this->trashed();
    }
}
