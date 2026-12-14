<?php

namespace App\Http\Controllers\ServiceConnectOrder;

use App\Http\Controllers\Controller;
use App\Models\Housewiring\LegacyServiceConnectOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceConnectOrderController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:service-connect-order-list|service-connect-order-create|service-connect-order-edit|service-connect-order-delete', ['only' => ['index']]);
    }

    /**
     * Read-only list of the legacy regular connection orders.
     */
    public function index(Request $request): View
    {
        $serviceConnectOrders = LegacyServiceConnectOrder::query()
            ->select(LegacyServiceConnectOrder::LIST_COLUMNS)
            ->regularConnections()
            ->when($request->filled('sco_no'), fn (Builder $query) => $query->where('SCONo', 'like', '%'.$request->input('sco_no').'%'))
            ->when($request->filled('name'), function (Builder $query) use ($request) {
                $searchedName = '%'.$request->input('name').'%';

                $query->where(fn (Builder $nameQuery) => $nameQuery
                    ->where('Lastname', 'like', $searchedName)
                    ->orWhere('Firstname', 'like', $searchedName));
            })
            ->when($request->filled('meter_no'), fn (Builder $query) => $query->where('MeterNo', 'like', '%'.$request->input('meter_no').'%'))
            ->orderByDesc('application_id')
            ->paginate(15)
            ->withQueryString();

        return view('service_connect_order.index', compact('serviceConnectOrders'));
    }
}
