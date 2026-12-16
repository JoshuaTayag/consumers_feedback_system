<?php

namespace App\Services\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use App\Models\MaterialRequisitionFormLiquidation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads warehouse documents from Prism: MRV and SERIV numbers for CETD processing, and the
 * MCRT (returned materials) and MST (salvaged materials) the requester picks when liquidating.
 */
class PrismWarehouseDocumentLookup
{
    private const WAREHOUSE_CONNECTION = 'prismWarehouseConnection';

    private const SYSTEM_CONNECTION = 'prismSystemConnection';

    /** MRV numbers not yet used on an MRF, newest first, for the search box. */
    public function searchFreeMrvNumbers(?string $search, int $page): LengthAwarePaginator
    {
        return $this->searchFreeNumbers('mrv', 'mrv_number', MaterialRequisitionFormLiquidation::TYPE_MRV, $search, $page);
    }

    /** SERIV numbers not yet used on an MRF, newest first, for the search box. */
    public function searchFreeSerivNumbers(?string $search, int $page): LengthAwarePaginator
    {
        return $this->searchFreeNumbers('seriv', 'seriv_number', MaterialRequisitionFormLiquidation::TYPE_SERIV, $search, $page);
    }

    /** MCRT numbers not yet used on another MRF, newest first. */
    public function freeMcrtNumbers(): Collection
    {
        $usedNumbers = MaterialRequisitionForm::whereNotNull('mcrt_no')->pluck('mcrt_no')->all();

        return DB::connection(self::WAREHOUSE_CONNECTION)->table('mcrt')
            ->whereNotIn('mcrt_number', $usedNumbers)
            ->orderByDesc('mcrt_number')
            ->pluck('mcrt_number');
    }

    /** MST numbers not yet used on another MRF, newest first. */
    public function freeMstNumbers(): Collection
    {
        $usedNumbers = MaterialRequisitionForm::whereNotNull('mst_no')->pluck('mst_no')->all();

        return DB::connection(self::WAREHOUSE_CONNECTION)->table('mst')
            ->whereNotIn('mst_number', $usedNumbers)
            ->orderByDesc('mst_number')
            ->pluck('mst_number');
    }

    /** @return array{number: string, date: ?string, returned_by: ?string, note: ?string, items: array}|null */
    public function mcrt(?string $mcrtNumber): ?array
    {
        if (! $mcrtNumber) {
            return null;
        }

        $mcrt = DB::connection(self::WAREHOUSE_CONNECTION)->table('mcrt')
            ->where('mcrt_number', $mcrtNumber)
            ->first(['id', 'mcrt_number', 'mcrt_date', 'returned_by_id', 'note']);

        if (! $mcrt) {
            return null;
        }

        return [
            'number' => $mcrt->mcrt_number,
            'date' => $mcrt->mcrt_date,
            'returned_by' => $this->employeeName($mcrt->returned_by_id !== null ? (string) $mcrt->returned_by_id : null),
            'note' => $mcrt->note,
            'items' => $this->documentItems('mcrt_item', 'mcrt_id', (string) $mcrt->id),
        ];
    }

    /** @return array{number: string, date: ?string, returned_by: ?string, note: ?string, items: array}|null */
    public function mst(?string $mstNumber): ?array
    {
        if (! $mstNumber) {
            return null;
        }

        $mst = DB::connection(self::WAREHOUSE_CONNECTION)->table('mst')
            ->where('mst_number', $mstNumber)
            ->first(['id', 'mst_number', 'mst_date', 'returned_by_id', 'remarks']);

        if (! $mst) {
            return null;
        }

        return [
            'number' => $mst->mst_number,
            'date' => $mst->mst_date,
            'returned_by' => $this->employeeName($mst->returned_by_id !== null ? (string) $mst->returned_by_id : null),
            'note' => $mst->remarks,
            'items' => $this->documentItems('mst_item', 'mst_id', (string) $mst->id),
        ];
    }

    private function searchFreeNumbers(string $table, string $numberColumn, string $referenceType, ?string $search, int $page): LengthAwarePaginator
    {
        $usedNumbers = MaterialRequisitionFormLiquidation::where('type', $referenceType)->pluck('type_number')->all();

        return DB::connection(self::WAREHOUSE_CONNECTION)->table($table)
            ->select("{$numberColumn} as id")
            ->when($search, fn ($query) => $query->where($numberColumn, 'like', '%'.$search.'%'))
            ->whereNotIn($numberColumn, $usedNumbers)
            ->orderByDesc($numberColumn)
            ->paginate(10, ['*'], 'page', $page);
    }

    /** @return array<int, array{code: ?string, description: ?string, quantity: int}> */
    private function documentItems(string $itemTable, string $documentColumn, string $documentId): array
    {
        return DB::connection(self::WAREHOUSE_CONNECTION)->table($itemTable)
            ->leftJoin('item', "{$itemTable}.item_id", '=', 'item.id')
            ->where("{$itemTable}.{$documentColumn}", $documentId)
            ->get(["{$itemTable}.quantity", 'item.code', 'item.description'])
            ->map(fn ($documentItem) => [
                'code' => $documentItem->code,
                'description' => $documentItem->description,
                'quantity' => (int) $documentItem->quantity,
            ])
            ->all();
    }

    /** "LASTNAME, Firstname M." of a Prism employee. Prism ids are GUIDs, so they are passed as text. */
    private function employeeName(?string $employeeId): ?string
    {
        if (! $employeeId) {
            return null;
        }

        $employee = DB::connection(self::SYSTEM_CONNECTION)->table('employee')
            ->where('id', $employeeId)
            ->first(['lastname', 'firstname', 'middlename']);

        if (! $employee) {
            return null;
        }

        $middleInitial = $employee->middlename ? ' '.substr($employee->middlename, 0, 1).'.' : '';

        return "{$employee->lastname}, {$employee->firstname}{$middleInitial}";
    }
}
