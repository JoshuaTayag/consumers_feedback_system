<?php

namespace App\Services\Pending\Handlers;

use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use Illuminate\Support\Collection;

/** Reference number and requester name of the MRFs behind a set of Pending rows. */
final class MaterialRequisitionFormSummaries
{
    /**
     * @param  Collection<int, Pending>  $pendings
     * @return array<int, array{reference: ?string, requester: ?string}>
     */
    public static function for(Collection $pendings): array
    {
        $materialRequisitionForms = MaterialRequisitionForm::whereIn('id', $pendings->pluck('table_id')->unique())->get()->keyBy('id');

        return $pendings->mapWithKeys(function (Pending $pending) use ($materialRequisitionForms) {
            $materialRequisitionForm = $materialRequisitionForms->get($pending->table_id);

            return [$pending->id => [
                'reference' => $materialRequisitionForm?->mer_number,
                'requester' => $materialRequisitionForm?->requested_name,
            ]];
        })->all();
    }
}
