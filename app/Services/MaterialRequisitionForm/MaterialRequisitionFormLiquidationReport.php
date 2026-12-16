<?php

namespace App\Services\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use App\Models\User;
use Illuminate\Support\Collection;

/** MRV & SERIV liquidation report: per requester, MRFs without and with a work order no. */
class MaterialRequisitionFormLiquidationReport
{
    /** @return array{without_work_order: Collection, with_work_order: Collection} */
    public function rows(): array
    {
        return [
            'without_work_order' => $this->rowsWhere(fn ($query) => $query->whereNull('with_wo')),
            'with_work_order' => $this->rowsWhere(fn ($query) => $query->whereNotNull('with_wo')),
        ];
    }

    /** @return Collection<int, array{requester: string, total: int, liquidated: int, unliquidated: int, disapproved: int, unliquidated_percent: int}> */
    private function rowsWhere(callable $workOrderFilter): Collection
    {
        $countsByRequester = MaterialRequisitionForm::query()
            ->tap($workOrderFilter)
            ->selectRaw('requested_id, COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS liquidated', [MaterialRequisitionForm::STATUS_LIQUIDATION_AUDITED])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS disapproved', [MaterialRequisitionForm::STATUS_DISAPPROVED])
            ->groupBy('requested_id')
            ->get();

        $requesterNames = User::whereIn('id', $countsByRequester->pluck('requested_id'))->pluck('name', 'id');

        return $countsByRequester
            ->map(function ($counts) use ($requesterNames) {
                $total = (int) $counts->total;
                $liquidated = (int) $counts->liquidated;
                $disapproved = (int) $counts->disapproved;
                $unliquidated = $total - $liquidated - $disapproved;

                return [
                    'requester' => $requesterNames[$counts->requested_id] ?? 'Unknown user',
                    'total' => $total,
                    'liquidated' => $liquidated,
                    'unliquidated' => $unliquidated,
                    'disapproved' => $disapproved,
                    'unliquidated_percent' => $total > 0 ? (int) round($unliquidated / $total * 100) : 0,
                ];
            })
            ->sortBy('requester')
            ->values();
    }
}
