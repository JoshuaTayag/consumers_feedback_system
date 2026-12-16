<?php

namespace App\Http\Controllers\Electrician;

use App\Http\Controllers\Controller;
use App\Models\Electrician;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** select2 searches used by the electrician pages (10 results per page). */
class ElectricianLookupController extends Controller
{
    public function __construct()
    {
        $this->middleware(ElectricianController::LIST_PERMISSIONS);
    }

    public function electricians(Request $request): JsonResponse
    {
        $searchText = trim((string) $request->query('search', ''));

        $electricians = Electrician::query()
            ->when($searchText !== '', function ($query) use ($searchText) {
                $query->where(function ($searchQuery) use ($searchText) {
                    $searchQuery->where('last_name', 'LIKE', "%{$searchText}%")
                        ->orWhere('first_name', 'LIKE', "%{$searchText}%")
                        ->orWhere('control_number', 'LIKE', "%{$searchText}%");
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(10, ['id', 'control_number', 'first_name', 'last_name']);

        return response()->json([
            'results' => $electricians->getCollection()->map(fn (Electrician $electrician) => [
                'id' => $electrician->id,
                'text' => $electrician->last_name.', '.$electrician->first_name.' ('.$electrician->control_number.')',
            ]),
            'pagination' => ['more' => $electricians->hasMorePages()],
        ]);
    }

    /**
     * Billing accounts for the "Electric Service Account" box, with the membership OR
     * and the date it was issued. The account comes from Billing and the OR date from
     * Membership, so they are read separately (they are different databases).
     */
    public function accounts(Request $request): JsonResponse
    {
        $searchText = trim((string) $request->query('search', ''));

        $billingAccounts = DB::connection('sqlSrvBilling')
            ->table('Consumers Table')
            ->select('Accnt No as id', 'Name', 'Address', 'OR No as or_no')
            ->when($searchText !== '', fn ($query) => $query->where('Accnt No', 'LIKE', "%{$searchText}%"))
            ->orderBy('Accnt No')
            ->paginate(10);

        $membershipIssueDates = $this->membershipIssueDates(collect($billingAccounts->items())->pluck('or_no'));

        return response()->json([
            'results' => collect($billingAccounts->items())->map(fn (object $billingAccount) => [
                'id' => trim((string) $billingAccount->id),
                'text' => trim($billingAccount->id.' | '.$billingAccount->Name.' | '.$billingAccount->Address, ' |'),
                'or_no' => trim((string) $billingAccount->or_no),
                'or_no_date' => $membershipIssueDates->get(trim((string) $billingAccount->or_no)),
            ]),
            'pagination' => ['more' => $billingAccounts->hasMorePages()],
        ]);
    }

    /** OR number => issue date (Y-m-d). Empty when Membership can't be reached. */
    private function membershipIssueDates(Collection $orNumbers): Collection
    {
        $orNumbers = $orNumbers->map(fn ($orNumber) => trim((string) $orNumber))->filter()->unique()->values();

        if ($orNumbers->isEmpty()) {
            return collect();
        }

        return rescue(fn () => DB::connection('sqlSrvMembership')
            ->table('Consumer Masterdatabase Table')
            ->whereIn('OR No', $orNumbers->all())
            ->get(['OR No', 'OR No Issued'])
            ->filter(fn (object $membership) => $membership->{'OR No Issued'} !== null)
            ->mapWithKeys(fn (object $membership) => [
                trim((string) $membership->{'OR No'}) => Carbon::parse($membership->{'OR No Issued'})->format('Y-m-d'),
            ]), collect(), report: true);
    }
}
