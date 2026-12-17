<?php

namespace App\Http\Controllers\Lifeline;

use App\Http\Controllers\Controller;
use App\Models\Lifeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LifelineLookupController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:lifeline-create|lifeline-edit');
    }

    /**
     * Billing accounts for the application form's account search (select2 format).
     * Accounts that already have a pending or approved application are shown but disabled.
     */
    public function accounts(Request $request): JsonResponse
    {
        $searchText = trim((string) $request->query('search', ''));

        $billingAccounts = DB::connection('sqlSrvBilling')
            ->table('Consumers Table')
            ->select('Accnt No as id', 'Name', 'Address')
            ->when($searchText !== '', fn ($query) => $query->where('Accnt No', 'LIKE', "%{$searchText}%"))
            ->orderBy('Accnt No')
            ->paginate(10);

        $pageAccountNumbers = collect($billingAccounts->items())->map(fn (object $billingAccount) => trim((string) $billingAccount->id));
        $openApplications = Lifeline::query()
            ->blockingAccount()
            ->whereIn('account_no', $pageAccountNumbers->all())
            ->get(['account_no', 'control_no', 'application_status'])
            ->keyBy(fn (Lifeline $lifeline) => trim((string) $lifeline->account_no));

        return response()->json([
            'results' => collect($billingAccounts->items())->map(function (object $billingAccount) use ($openApplications) {
                $accountNumber = trim((string) $billingAccount->id);
                $openApplication = $openApplications->get($accountNumber);
                $accountText = trim($accountNumber.' | '.$billingAccount->Name.' | '.$billingAccount->Address, ' |');

                return [
                    'id' => $accountNumber,
                    'text' => $openApplication
                        ? "{$accountText} (has a {$openApplication->statusLabel()['label']} application {$openApplication->control_no})"
                        : $accountText,
                    'disabled' => $openApplication !== null,
                ];
            }),
            'pagination' => ['more' => $billingAccounts->hasMorePages()],
        ]);
    }
}
