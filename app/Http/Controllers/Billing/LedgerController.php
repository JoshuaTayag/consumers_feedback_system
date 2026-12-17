<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Services\Billing\ConsumerLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Consumer ledger, open to every logged-in user. Search by account no., name or meter no.;
 * one match opens the account, several show a list to pick from.
 */
class LedgerController extends Controller
{
    public function __construct(private readonly ConsumerLedgerService $ledgerService)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        $searchText = Str::limit(trim((string) $request->query('search', '')), 60, '');
        $accountNumber = trim((string) $request->query('account', ''));

        if ($accountNumber !== '') {
            return $this->showAccount($accountNumber, $searchText);
        }

        if ($searchText === '') {
            return view('billing.ledger_index', ['searchText' => '', 'searchResults' => null]);
        }

        $searchResults = $this->ledgerService->searchAccounts($searchText);

        if ($searchResults->count() === 1) {
            return redirect()->route('ledger.index', ['account' => $searchResults->first()->{'Accnt No'}, 'search' => $searchText]);
        }

        return view('billing.ledger_index', compact('searchText', 'searchResults'));
    }

    /** Old search links (e.g. from the change meter list) still work. */
    public function legacySearch(Request $request): RedirectResponse
    {
        if ($request->filled('account_no')) {
            return redirect()->route('ledger.index', ['account' => trim((string) $request->query('account_no'))]);
        }

        $searchText = $request->query('serial_no') ?: $request->query('account_name');

        return redirect()->route('ledger.index', array_filter(['search' => trim((string) $searchText)]));
    }

    private function showAccount(string $accountNumber, string $searchText): View|RedirectResponse
    {
        $account = $this->ledgerService->findAccount($accountNumber);

        if ($account === null) {
            return redirect()->route('ledger.index', array_filter(['search' => $searchText]))
                ->with('error', 'No account found with account no. '.ConsumerLedgerService::formatAccountNumber($accountNumber).'.');
        }

        $accountNumber = $account->{'Accnt No'};
        $bills = $this->ledgerService->bills($accountNumber);

        return view('billing.ledger_index', [
            'searchText' => $searchText,
            'searchResults' => null,
            'account' => $account,
            'bills' => $bills,
            'unpaidSummary' => $this->ledgerService->unpaidSummary($bills),
            'monthlyKwh' => $this->ledgerService->monthlyKwh($accountNumber),
            'changeMeterRequests' => $this->ledgerService->changeMeterRequests($accountNumber),
            'coordinates' => ConsumerLedgerService::coordinates($account),
            'googleMapsKey' => config('services.google_maps.key'),
        ]);
    }
}
