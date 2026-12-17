<?php

namespace App\Http\Controllers;

use DB;
use Illuminate\Http\Request;

/** Account lookups for the public API (api/fetch-account). The ledger page is Billing\LedgerController. */
class AccountLedgerController extends Controller
{
    public function fetchAccount(Request $request)
    {
        $account_no = $request->account_no;

        if (! is_numeric($account_no)) {
            return ['status_message' => 'false'];
        }

        $cons = DB::connection('sqlSrvBilling')->table('Consumers Table')
            ->where('Accnt No', $account_no)
            ->where('Acct Stat', '1')
            ->first(['Accnt No', 'Name']);

        if (! $cons) {
            return ['status_message' => 'false'];
        }

        // Single query pulls everything needed for both "latest bill details"
        // and "total_bill" — the original code ran two separate joined
        // queries against Consumers Table + Ledger Table for this.
        $bills = DB::connection('sqlSrvBilling')->table('Ledger Table')
            ->where('Account No', $account_no)
            ->whereNotNull('PaidOR') // adjust if PaidOR isn't nullable — see note below
            ->orderByDesc('RateID')
            ->select('RateID', 'BillAmt', 'BillNo', DB::raw('[KWH Used] as kwh_used'), 'DueDate')
            ->get();

        if ($bills->isEmpty()) {
            return [
                'details' => [['BillAmt' => 0.0, 'kwh_used' => 'None', 'Name' => $cons->Name]],
                'total_bill' => 0.0,
                'current_date' => 'None',
                'due_date' => 'None',
                'status_message' => 'true',
            ];
        }

        $latest = $bills->first();
        $bill_no = $latest->RateID;
        $due_date = $latest->DueDate;

        $detailsRow = (array) $latest;
        $detailsRow['Name'] = $cons->Name;

        return [
            'details' => [$detailsRow],
            'total_bill' => $bills->sum('BillAmt'), // summed in-memory, no extra DB round trip
            'current_date' => date('F', mktime(0, 0, 0, substr($bill_no, 4, -1), 10)).' - '.substr($bill_no, 0, 4),
            'due_date' => date('F', mktime(0, 0, 0, substr($due_date, 5, -16), 10)).' '.substr($due_date, 8, -12).', '.substr($due_date, 0, -19),
            'status_message' => 'true',
        ];
    }

    public function fetchAccountDetails($type, $value)
    {
        if ($type === 'name' && ! is_string($value)) {
            return response()->json([
                'status_message' => 'Invalid value. Name must be a string.',
            ], 400);
        }

        if ($type === 'account_no') {
            if (! ctype_digit($value) || strlen($value) !== 10) {
                return response()->json([
                    'status_message' => 'Invalid value. Account No must be exactly 10 digits.',
                ], 400);
            }
        }

        $details = DB::connection('sqlSrvBilling')
            ->table('Consumers Table')
            ->when(
                $type === 'name',
                fn ($query) => $query->where('Name', 'LIKE', "%{$value}%"),
                fn ($query) => $query->where('Accnt No', '=', $value)
            )
            ->select('Name', 'Accnt No', 'Serial No')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return array_map(
                    // utf8_encode() is deprecated as of PHP 8.2. mb_convert_encoding
                    // is the direct replacement for the common Latin-1 -> UTF-8 case.
                    // Longer term, fixing the column/connection collation on the SQL
                    // Server side removes the need for this conversion entirely.
                    fn ($v) => is_string($v) ? trim(mb_convert_encoding($v, 'UTF-8', 'ISO-8859-1')) : $v,
                    (array) $item
                );
            });

        return response()->json([
            'status_message' => 'success',
            'details' => $details,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
