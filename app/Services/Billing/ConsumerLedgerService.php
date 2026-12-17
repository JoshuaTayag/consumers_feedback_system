<?php

namespace App\Services\Billing;

use App\Models\ChangeMeterRequest;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only lookups for the ledger page: consumers and bills from the Billing database, monthly
 * kWh from the History database (about 30 million rows).
 *
 * Their text columns are CHAR with an SQL collation. A plain query parameter is sent as Unicode,
 * which makes SQL Server convert every row and skip the index (about 2 seconds per account on the
 * history table, 16 with the old grouping). Comparing against CAST(? AS VARCHAR) keeps the index
 * seek (a few milliseconds), so every text filter here goes through whereText()/whereTextLike().
 */
class ConsumerLedgerService
{
    public const MAX_SEARCH_RESULTS = 50;

    public const MAX_BILLS = 500;

    private const ACCOUNT_NUMBER_LENGTH = 10;

    private const CONSUMER_COLUMNS = [
        'Accnt No', 'Name', 'Address', 'Cons Type', 'Acct Stat', 'Serial No', 'Brand', 'Noma', 'Seq-No', 'Book No',
        'Remarks', 'Latitude as Latitude', 'Longitude as Longitude', 'LFflag', 'LFdate', 'LatestDateRdng', 'Date',
    ];

    /** Acct Stat value of an active account; 0 is inactive. */
    public const ACTIVE_ACCOUNT_STATUS = '1';

    /**
     * Accounts matching an account no. (with or without dashes), part of a name or part of a meter no.
     *
     * @return Collection<int, object>
     */
    public function searchAccounts(string $searchText): Collection
    {
        $searchText = trim($searchText);

        if ($searchText === '') {
            return collect();
        }

        $accountNumber = self::normalizeAccountNumber($searchText);
        $query = $this->billing()->table('Consumers Table')->select(['Accnt No', 'Name', 'Address', 'Serial No', 'Acct Stat']);

        if ($accountNumber !== null) {
            $this->whereText($query, 'Accnt No', $accountNumber, self::ACCOUNT_NUMBER_LENGTH);
        } else {
            $query->where(function (Builder $searchQuery) use ($searchText) {
                $this->whereTextLike($searchQuery, 'Name', "%{$searchText}%");
                $this->whereTextLike($searchQuery, 'Serial No', "%{$searchText}%", 'or');

                if (ctype_digit(str_replace('-', '', $searchText))) {
                    $this->whereTextLike($searchQuery, 'Accnt No', str_replace('-', '', $searchText).'%', 'or');
                }
            });
        }

        return $query->orderBy('Name')->limit(self::MAX_SEARCH_RESULTS)->get()->map(fn (object $account) => $this->trimText($account));
    }

    public function findAccount(string $accountNumber): ?object
    {
        $accountNumber = self::normalizeAccountNumber($accountNumber);

        if ($accountNumber === null) {
            return null;
        }

        $account = $this->whereText($this->billing()->table('Consumers Table')->select(self::CONSUMER_COLUMNS), 'Accnt No', $accountNumber, self::ACCOUNT_NUMBER_LENGTH)->first();

        return $account ? $this->trimText($account) : null;
    }

    /**
     * Latest bills first. A bill is paid when it has an OR no.
     *
     * @return Collection<int, object>
     */
    public function bills(string $accountNumber): Collection
    {
        $query = $this->billing()->table('Ledger Table')
            ->select(['BillNo', 'BillDate', 'DueDate', 'HisPrev', 'Present Reading', 'KWH Used', 'BillAmt', 'Billed', 'PaidOR']);

        return $this->whereText($query, 'Account No', $accountNumber, self::ACCOUNT_NUMBER_LENGTH)
            ->orderByDesc('DueDate')
            ->limit(self::MAX_BILLS)
            ->get()
            ->map(function (object $bill) {
                $bill = $this->trimText($bill);
                $bill->is_paid = filled($bill->PaidOR);

                return $bill;
            });
    }

    /**
     * Unpaid bill count and total.
     *
     * @param  Collection<int, object>  $bills
     * @return array{count: int, total: float}
     */
    public function unpaidSummary(Collection $bills): array
    {
        $unpaidBills = $bills->where('is_paid', false);

        return ['count' => $unpaidBills->count(), 'total' => round((float) $unpaidBills->sum('BillAmt'), 2)];
    }

    /**
     * kWh used per month, oldest first, for the chart. When a month was posted more than once,
     * the latest posting counts.
     *
     * @return array<int, array{month: string, kwh: int}>
     */
    public function monthlyKwh(string $accountNumber): array
    {
        $query = DB::connection('sqlSrvHistory')->table('History Table')->select(['Hiskey', 'YearMonth', 'KWH Used']);

        return $this->whereText($query, 'Account No', $accountNumber, self::ACCOUNT_NUMBER_LENGTH)
            ->orderBy('Hiskey')
            ->get()
            ->filter(fn (object $row) => preg_match('/^\d{6}$/', trim((string) $row->YearMonth)) === 1)
            ->keyBy(fn (object $row) => trim((string) $row->YearMonth))
            ->sortKeys()
            ->map(fn (object $row, string $yearMonth) => [
                'month' => substr($yearMonth, 0, 4).'-'.substr($yearMonth, 4, 2).'-01',
                'kwh' => (int) round((float) $row->{'KWH Used'}),
            ])
            ->values()
            ->all();
    }

    /** @return Collection<int, ChangeMeterRequest> */
    public function changeMeterRequests(string $accountNumber): Collection
    {
        return ChangeMeterRequest::where('account_number', $accountNumber)->orderByDesc('id')->get(['id', 'control_no', 'status']);
    }

    /** The 10-digit account no. in the search text ("1012345678" or "10-1234-5678"), or null. */
    public static function normalizeAccountNumber(string $text): ?string
    {
        $digits = str_replace(['-', ' '], '', trim($text));

        return ctype_digit($digits) && strlen($digits) === self::ACCOUNT_NUMBER_LENGTH ? $digits : null;
    }

    /** "1012345678" as "10-1234-5678". */
    public static function formatAccountNumber(?string $accountNumber): string
    {
        $accountNumber = trim((string) $accountNumber);

        return strlen($accountNumber) === self::ACCOUNT_NUMBER_LENGTH
            ? substr($accountNumber, 0, 2).'-'.substr($accountNumber, 2, 4).'-'.substr($accountNumber, 6, 4)
            : $accountNumber;
    }

    public static function isActive(object $account): bool
    {
        return trim((string) $account->{'Acct Stat'}) === self::ACTIVE_ACCOUNT_STATUS;
    }

    /** Map coordinates of the account, or null when they are missing or not valid. */
    public static function coordinates(object $account): ?array
    {
        $latitude = trim((string) ($account->Latitude ?? ''));
        $longitude = trim((string) ($account->Longitude ?? ''));

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;

        if ($latitude === 0.0 || $longitude === 0.0 || abs($latitude) > 90 || abs($longitude) > 180) {
            return null;
        }

        return ['lat' => $latitude, 'lng' => $longitude];
    }

    private function billing(): ConnectionInterface
    {
        return DB::connection('sqlSrvBilling');
    }

    private function whereText(Builder $query, string $column, string $value, int $length): Builder
    {
        return $query->whereRaw("[{$column}] = CAST(? AS VARCHAR({$length}))", [$value]);
    }

    private function whereTextLike(Builder $query, string $column, string $pattern, string $boolean = 'and'): Builder
    {
        return $query->whereRaw("[{$column}] LIKE CAST(? AS VARCHAR(100))", [$pattern], $boolean);
    }

    /** CHAR columns come back padded with spaces. */
    private function trimText(object $row): object
    {
        foreach (get_object_vars($row) as $column => $value) {
            if (is_string($value)) {
                $row->{$column} = trim($value);
            }
        }

        return $row;
    }
}
