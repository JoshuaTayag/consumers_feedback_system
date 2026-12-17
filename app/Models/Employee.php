<?php

namespace App\Models;

use App\Services\UserManagement\EmployeeSignatureStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'prefix',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'position',
        'signature_path',
    ];

    /** Name as printed on documents, e.g. "Engr. Juan D. Cruz". */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->prefix} {$this->first_name} ".
                    ($this->middle_name ? substr($this->middle_name, 0, 1).'. ' : '').
                    "{$this->last_name}{$this->suffix}");
    }

    /** The linked login, including a deactivated one. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function scopeSearch(Builder $query, string $searchText): Builder
    {
        return $query->where(function (Builder $searchQuery) use ($searchText) {
            $searchQuery->where('first_name', 'like', "%{$searchText}%")
                ->orWhere('last_name', 'like', "%{$searchText}%")
                ->orWhere('position', 'like', "%{$searchText}%")
                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('email', 'like', "%{$searchText}%"));
        });
    }

    /** Full path of the signature image on disk, for the PDFs; null when there is none. */
    public function signatureFilePath(): ?string
    {
        return app(EmployeeSignatureStorage::class)->absolutePath($this->signature_path);
    }

    public function hasSignature(): bool
    {
        return $this->signatureFilePath() !== null;
    }
}
