<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Http\Controllers\Controller;
use App\Models\ChangeMeterRequest;
use OwenIt\Auditing\Models\Audit;

/**
 * Change history of a change meter request, shown on its view page. Like the view page,
 * it is open to every logged-in user (the Billing ledger and Meters pages link there).
 */
class ChangeMeterRequestAuditLogController extends Controller
{
    /** Fields shown for a "created" audit in the view page. */
    private const CREATED_FIELDS = ['control_no', 'first_name', 'last_name', 'account_number', 'area_id', 'municipality_id', 'barangay_id', 'old_meter_no', 'type_of_meter', 'created_by'];

    /** Fields exported for a "created" audit in the CSV. */
    private const EXPORTED_CREATED_FIELDS = ['control_no', 'first_name', 'last_name', 'account_number', 'area_id', 'old_meter_no', 'type_of_meter'];

    private const EXPORTED_DELETED_FIELDS = ['control_no', 'first_name', 'last_name', 'account_number', 'status'];

    public function index(string $id)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($id);
        $audits = $changeMeterRequest->audits()->with('user')->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $audits->map(fn (Audit $audit) => [
                'id' => $audit->id,
                'event' => $audit->event,
                'user_name' => $audit->user?->name ?? 'System',
                'created_at' => $audit->created_at->format('M d, Y h:i A'),
                'changes' => $this->changedFields($audit),
                'created_data' => $this->createdFields($audit),
                'ip_address' => $audit->ip_address,
                'user_agent' => $audit->user_agent,
            ]),
            'total' => $audits->count(),
        ]);
    }

    public function export(string $id)
    {
        $changeMeterRequest = ChangeMeterRequest::findOrFail($id);
        $audits = $changeMeterRequest->audits()->with('user')->latest()->get();
        $fileName = 'change_meter_audit_logs_'.$changeMeterRequest->control_no.'_'.date('Y-m-d_H-i-s').'.csv';

        return response()->streamDownload(function () use ($audits, $changeMeterRequest) {
            $csvFile = fopen('php://output', 'w');
            fputcsv($csvFile, ['Control No', 'Date & Time', 'User', 'Event', 'Field Changed', 'Old Value', 'New Value', 'IP Address', 'User Agent']);

            foreach ($audits as $audit) {
                foreach ($this->exportRows($audit) as [$fieldLabel, $oldValue, $newValue]) {
                    fputcsv($csvFile, [
                        $changeMeterRequest->control_no,
                        $audit->created_at->format('M d, Y h:i A'),
                        $audit->user?->name ?? 'System',
                        ucfirst($audit->event),
                        $fieldLabel,
                        $oldValue,
                        $newValue,
                        $audit->ip_address,
                        $audit->user_agent,
                    ]);
                }
            }

            fclose($csvFile);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array<int, array{field: string, old_value: mixed, new_value: mixed}>
     */
    private function changedFields(Audit $audit): array
    {
        if ($audit->event !== 'updated' || ! $audit->old_values || ! $audit->new_values) {
            return [];
        }

        $changedFields = [];
        foreach ($audit->new_values as $field => $newValue) {
            if (array_key_exists($field, $audit->old_values) && $audit->old_values[$field] != $newValue) {
                $changedFields[] = [
                    'field' => $this->fieldLabel($field),
                    'old_value' => $audit->old_values[$field] ?? 'NULL',
                    'new_value' => $newValue ?? 'NULL',
                ];
            }
        }

        return $changedFields;
    }

    /**
     * The important initial values of a "created" audit, or its first 8 values when none of them are there.
     *
     * @return array<int, array{field: string, value: mixed}>
     */
    private function createdFields(Audit $audit): array
    {
        if ($audit->event !== 'created' || ! $audit->new_values) {
            return [];
        }

        $shownValues = array_intersect_key($audit->new_values, array_flip(self::CREATED_FIELDS));
        if ($shownValues === []) {
            $shownValues = array_slice($audit->new_values, 0, 8, true);
        } else {
            // Keep the order of CREATED_FIELDS
            $shownValues = array_replace(array_intersect_key(array_flip(self::CREATED_FIELDS), $shownValues), $shownValues);
        }

        return collect($shownValues)
            ->map(fn ($value, $field) => ['field' => $this->fieldLabel($field), 'value' => $value ?? 'NULL'])
            ->values()
            ->all();
    }

    /**
     * CSV rows of one audit as [field label, old value, new value].
     *
     * @return array<int, array{0: string, 1: mixed, 2: mixed}>
     */
    private function exportRows(Audit $audit): array
    {
        if ($audit->event === 'created' && $audit->new_values) {
            $rows = [];
            foreach (self::EXPORTED_CREATED_FIELDS as $field) {
                if (array_key_exists($field, $audit->new_values)) {
                    $rows[] = [$this->fieldLabel($field), '-', $audit->new_values[$field] ?? 'NULL'];
                }
            }

            return $rows;
        }

        if ($audit->event === 'updated' && $audit->old_values && $audit->new_values) {
            return array_map(fn (array $change) => [$change['field'], $change['old_value'], $change['new_value']], $this->changedFields($audit));
        }

        if ($audit->event === 'deleted' && $audit->old_values) {
            $rows = [];
            foreach (self::EXPORTED_DELETED_FIELDS as $field) {
                if (array_key_exists($field, $audit->old_values)) {
                    $rows[] = [$this->fieldLabel($field), $audit->old_values[$field] ?? 'NULL', '-'];
                }
            }

            return $rows;
        }

        return [[$audit->event === 'created' ? 'Record Created' : 'Record '.ucfirst($audit->event), '-', '-']];
    }

    private function fieldLabel(string $field): string
    {
        return ucwords(str_replace('_', ' ', $field));
    }
}
