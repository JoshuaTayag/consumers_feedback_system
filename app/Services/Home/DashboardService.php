<?php

namespace App\Services\Home;

use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestSlip;
use App\Models\Electrician;
use App\Models\Lifeline;
use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormRequestLimit;
use App\Services\Meter\MeterAvailabilityService;
use App\Support\ModulePermissions as Permissions;

/**
 * "Needs your action" cards on the home page. Each card only appears for users who can open
 * that module, and each count links to the matching list.
 */
class DashboardService
{
    public function __construct(
        private readonly MaterialRequisitionFormRequestLimit $requestLimit,
        private readonly MeterAvailabilityService $meterAvailability,
    ) {
    }

    /**
     * @return array<int, array{title: string, icon: string, items: array<int, array{label: string, count: int, url: string, tone: string}>}>
     */
    public function cardsFor(User $user): array
    {
        $cards = [$this->pendingApprovalsCard($user)];

        if ($user->canAny(Permissions::CHANGE_METER) || $user->canAny(Permissions::CHANGE_METER_SLIP)) {
            $cards[] = $this->changeMeterCard($user);
        }

        if ($user->canAny(Permissions::MATERIAL_REQUISITION_FORM)) {
            $cards[] = $this->materialRequisitionFormCard($user);
        }

        if ($user->canAny(Permissions::LIFELINE)) {
            $cards[] = $this->lifelineCard();
        }

        if ($user->canAny(Permissions::KWH_METER) || $user->canAny(Permissions::ELECTRICIAN)) {
            $cards[] = $this->metersAndElectriciansCard($user);
        }

        return $cards;
    }

    private function pendingApprovalsCard(User $user): array
    {
        return $this->card('Pending Approvals', 'fa-bell', [
            $this->item('Waiting for you', Pending::forRecipient($user->id)->waiting()->count(), route('pending.index', ['status' => Pending::STATUS_PENDING]), 'danger'),
        ]);
    }

    private function changeMeterCard(User $user): array
    {
        $items = [];

        if ($user->canAny(Permissions::CHANGE_METER)) {
            $requestCounts = ChangeMeterRequest::query()
                ->selectRaw('SUM(CASE WHEN status IS NULL THEN 1 ELSE 0 END) AS unacted_count')
                ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS dispatched_count', [ChangeMeterRequest::STATUS_DISPATCHED])
                ->first();

            $items[] = $this->item('Waiting for dispatch', (int) $requestCounts?->unacted_count, route('indexCM', ['status' => 'unacted']), 'warning');
            $items[] = $this->item('Dispatched, not yet acted', (int) $requestCounts?->dispatched_count, route('indexCM', ['status' => 'dispatched']), 'info');
        }

        if ($user->canAny(Permissions::CHANGE_METER_SLIP)) {
            $items[] = $this->item('Slips waiting to be accepted', ChangeMeterRequestSlip::pending()->count(), route('change-meter-request-slip.index', ['status' => ChangeMeterRequestSlip::STATUS_PENDING]), 'warning');
        }

        return $this->card('Change Meter', 'fa-tachometer-alt', $items);
    }

    private function materialRequisitionFormCard(User $user): array
    {
        $forLiquidationCount = MaterialRequisitionForm::where('requested_id', $user->id)
            ->where('status', MaterialRequisitionForm::STATUS_FOR_LIQUIDATION)
            ->count();

        return $this->card('MER', 'fa-clipboard-list', [
            $this->item('Your MRFs to liquidate', $forLiquidationCount, route('material-requisition-form.index'), 'warning'),
            $this->item("Past the {$this->requestLimit->liquidationDays()}-day limit", $this->requestLimit->overdueFormsOf($user)->count(), route('material-requisition-form.index'), 'danger'),
        ]);
    }

    private function lifelineCard(): array
    {
        return $this->card('Lifeline', 'fa-hand-holding-heart', [
            $this->item('Waiting to upload to Billing', Lifeline::pending()->count(), route('lifeline.index', ['status' => Lifeline::STATUS_PENDING]), 'warning'),
            $this->item('Expiring within '.Lifeline::DAYS_BEFORE_EXPIRY_WARNING.' days', Lifeline::withValidity(Lifeline::VALIDITY_EXPIRING_SOON)->count(), route('lifeline.index', ['validity' => Lifeline::VALIDITY_EXPIRING_SOON]), 'info'),
        ]);
    }

    private function metersAndElectriciansCard(User $user): array
    {
        $items = [];

        if ($user->canAny(Permissions::KWH_METER)) {
            $meterSummary = $this->meterAvailability->summary();
            $items[] = $this->item('Meters available', $meterSummary['available'], route('meters.index', ['status' => 'available']), 'success');
            $items[] = $this->item('Meters owed to kWh requests', $meterSummary['reserved'], route('kwh-meter-request.index'), 'info');
        }

        if ($user->canAny(Permissions::ELECTRICIAN)) {
            $items[] = $this->item('Electrician accreditations expiring soon', Electrician::expiringSoon()->count(), route('electrician.index', ['validity' => Electrician::VALIDITY_EXPIRING_SOON]), 'warning');
        }

        return $this->card('Meters & Electricians', 'fa-boxes', $items);
    }

    private function card(string $title, string $icon, array $items): array
    {
        return compact('title', 'icon', 'items');
    }

    private function item(string $label, int $count, string $url, string $tone): array
    {
        return compact('label', 'count', 'url', 'tone');
    }
}
