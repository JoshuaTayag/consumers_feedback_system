<?php

namespace App\Models\Housewiring;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Read-only view of the legacy Housewiring "Service Connect Table".
 *
 * New service connect orders will be stored in the main database; this model
 * only lists the historical records.
 */
class LegacyServiceConnectOrder extends Model
{
    use SoftDeletes;

    /** Regular connection SCO numbers are plain 5 or 6 digit numbers, e.g. 185826. */
    public const REGULAR_CONNECTION_DIGIT_COUNTS = [5, 6];

    /** Columns shown in the list; the legacy table has about 170 columns. */
    public const LIST_COLUMNS = [
        'application_id',
        'SCONo',
        'Lastname',
        'Firstname',
        'MiddleName',
        'Spouse',
        'Sitio',
        'Brgy',
        'Municipality',
        'MeterNo',
        'Date Installed',
        'ProcessDate',
    ];

    public $timestamps = false;

    protected $connection = 'sqlSrvHousewiring';

    protected $table = 'Service Connect Table';

    protected $primaryKey = 'application_id';

    protected $guarded = ['*'];

    protected $casts = [
        'ProcessDate' => 'datetime',
        'Date Installed' => 'datetime',
    ];

    /**
     * Only SCO numbers made of exactly 5 or 6 digits (surrounding spaces ignored).
     * SQL Server matches digits with LIKE '[0-9]'; SQLite (tests) uses GLOB.
     */
    public function scopeRegularConnections(Builder $query): Builder
    {
        $patternOperator = $query->getConnection()->getDriverName() === 'sqlsrv' ? 'LIKE' : 'GLOB';

        return $query->where(function (Builder $digitsQuery) use ($patternOperator) {
            foreach (self::REGULAR_CONNECTION_DIGIT_COUNTS as $digitCount) {
                $digitsQuery->orWhereRaw(
                    "LTRIM(RTRIM(SCONo)) {$patternOperator} ?",
                    [str_repeat('[0-9]', $digitCount)]
                );
            }
        });
    }

    public function fullName(): string
    {
        $firstAndMiddleName = trim($this->Firstname.' '.$this->MiddleName);

        return trim($this->Lastname.($firstAndMiddleName !== '' ? ', '.$firstAndMiddleName : ''));
    }

    public function address(): string
    {
        return collect([$this->Sitio, $this->Brgy, $this->Municipality])
            ->map(fn (?string $addressPart) => trim((string) $addressPart))
            ->filter()
            ->implode(', ');
    }
}
