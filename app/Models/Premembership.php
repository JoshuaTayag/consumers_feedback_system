<?php

namespace App\Models;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/** A person who attended the Pre-membership Seminar (PMS). */
class Premembership extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'pre_membership';

    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'spouse',
        'joint',
        'single',
        'date_of_birth',
        'contact_no',
        'district_id',
        'municipality_id',
        'barangay_id',
        'sitio',
        'date_and_time_conducted',
        'pms_conductor',
        'place_conducted',
        'juridical',
    ];

    protected $casts = [
        'joint' => 'boolean',
        'single' => 'boolean',
        'juridical' => 'boolean',
        'date_of_birth' => 'date',
        'date_and_time_conducted' => 'datetime',
    ];

    /** Older records got this fake birth date when none was entered. */
    public const PLACEHOLDER_DATE_OF_BIRTH = '2023-07-14';

    public function hasPlaceholderDateOfBirth(): bool
    {
        return $this->date_of_birth?->format('Y-m-d') === self::PLACEHOLDER_DATE_OF_BIRTH;
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function fullName(): string
    {
        return trim(preg_replace('/\s+/', ' ', "{$this->first_name} {$this->middle_name} {$this->last_name}"));
    }

    public function fullAddress(): string
    {
        return collect([
            $this->sitio,
            $this->barangay?->barangay_name,
            $this->municipality?->municipality_name,
            $this->district?->district_name,
        ])->map(fn ($part) => trim((string) $part))->filter()->implode(', ');
    }

    /** "Joint", "Juridical" or "Single", as shown on the list. */
    public function membershipKind(): string
    {
        return match (true) {
            $this->juridical => 'Juridical',
            $this->joint => 'Joint',
            default => 'Single',
        };
    }

    /** Search by first name, last name or PMS conductor. */
    public function scopeSearch(Builder $query, string $searchText): Builder
    {
        return $query->where(function ($searchQuery) use ($searchText) {
            $searchQuery->where('first_name', 'LIKE', "%{$searchText}%")
                ->orWhere('last_name', 'LIKE', "%{$searchText}%")
                ->orWhere('pms_conductor', 'LIKE', "%{$searchText}%");
        });
    }
}
