<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A member in the legacy Membership database ("Consumer Masterdatabase Table"). The old
 * membership system uses the same table, so values keep its format: fixed-size text columns
 * (padded with spaces), and district, municipality and barangay saved as names.
 */
class Membership extends Model implements Auditable
{
    use HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    /** Column sizes in the legacy table; longer values would be rejected by SQL Server. */
    public const COLUMN_SIZES = [
        'OR No' => 8,
        'First Name' => 25,
        'Middle Name' => 15,
        'Last Name' => 25,
        'Joint Name' => 20,
        'Sitio' => 15,
        'Municipality' => 50,
        'Brgy' => 50,
        'District' => 50,
        'Status' => 30,
        'MemType' => 20,
        'Celphone' => 16,
        'Remarks' => 200,
    ];

    protected $connection = 'sqlSrvMembership';

    protected $table = 'Consumer Masterdatabase Table';

    protected $fillable = [
        'OR No',
        'OR No Issued',
        'First Name',
        'Middle Name',
        'Last Name',
        'DateBirth',
        'Sitio',
        'Brgy',
        'Municipality',
        'District',
        'Joint',
        'Joint Name',
        'MemType',
        'Celphone',
        'Status',
        'Remarks',
    ];

    protected $casts = [
        'OR No Issued' => 'datetime',
        'DateBirth' => 'datetime',
        'Joint' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /** The status names staff can pick, as the old membership system writes them. */
    public static function statusOptions(): array
    {
        return collect(config('constants.membership_status'))->pluck('status_name')->all();
    }

    public static function typeOptions(): array
    {
        return collect(config('constants.membership_type'))->pluck('name')->all();
    }

    /** A column's value without the padding spaces of the fixed-size legacy columns. */
    public function text(string $column): string
    {
        return trim((string) $this->getAttribute($column));
    }

    public function fullName(): string
    {
        return trim(preg_replace('/\s+/', ' ', "{$this->text('First Name')} {$this->text('Middle Name')} {$this->text('Last Name')}"));
    }

    public function fullAddress(): string
    {
        return collect(['Sitio', 'Brgy', 'Municipality', 'District'])
            ->map(fn (string $column) => $this->text($column))
            ->filter()
            ->implode(', ');
    }

    /** Search by OR no., first name or last name. */
    public function scopeSearch(Builder $query, string $searchText): Builder
    {
        return $query->where(function ($searchQuery) use ($searchText) {
            $searchQuery->where('OR No', 'LIKE', "%{$searchText}%")
                ->orWhere('First Name', 'LIKE', "%{$searchText}%")
                ->orWhere('Last Name', 'LIKE', "%{$searchText}%");
        });
    }
}
