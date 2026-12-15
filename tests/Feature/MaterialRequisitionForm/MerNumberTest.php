<?php

namespace Tests\Feature\MaterialRequisitionForm;

use App\Models\DataManagement\Municipality;
use App\Models\MaterialRequisitionForm;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MerNumberGenerator;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesMaterialRequisitionForms;
use Tests\DatabaseTestCase;

class MerNumberTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesMaterialRequisitionForms;

    public function test_new_mrfs_get_the_next_number_of_their_year(): void
    {
        $this->travelTo('2026-03-01 08:00:00');

        $this->assertSame('26-00001', $this->createMaterialRequisitionForm()->mer_number);
        $this->assertSame('26-00002', $this->createMaterialRequisitionForm()->mer_number);
    }

    public function test_the_counter_restarts_every_year(): void
    {
        $this->travelTo('2026-12-31 23:59:00');
        $this->createMaterialRequisitionForm();
        $this->createMaterialRequisitionForm();

        $this->travelTo('2027-01-01 00:01:00');

        $this->assertSame('27-00001', $this->createMaterialRequisitionForm()->mer_number);
    }

    public function test_the_number_never_changes_after_it_is_given(): void
    {
        $materialRequisitionForm = $this->createMaterialRequisitionForm();
        $merNumber = $materialRequisitionForm->mer_number;

        $materialRequisitionForm->update(['project_name' => 'RENAMED', 'mer_number' => '99-99999']);

        $this->assertSame($merNumber, $materialRequisitionForm->refresh()->mer_number);
    }

    public function test_saving_an_mrf_shows_its_mer_number(): void
    {
        $this->travelTo('2026-05-10 09:00:00');
        $this->actingAsUserWithPermissions(['material-requisition-form-create']);

        $this->post(route('material-requisition-form.store'), [
            'project_name' => 'LINE EXTENSION',
            'approved_by' => User::factory()->create()->id,
            'area_id' => 1,
            'district' => 1,
            'municipality' => 1,
        ])->assertSessionHas('success', 'Record Successfully Created!<br>MER No. 26-00001');
    }

    public function test_backfill_keeps_the_old_numbers_and_continues_after_them(): void
    {
        $this->travelTo('2026-06-01 10:00:00');
        $municipality = Municipality::factory()->create();
        $legacyRow = fn (int $id, string $createdAt) => [
            'id' => $id,
            'project_name' => 'OLD',
            'district_id' => $municipality->district_id,
            'municipality_id' => $municipality->id,
            'status' => 1,
            'requested_id' => 1,
            'requested_by' => $createdAt,
            'approved_id' => 1,
            'area_id' => 1,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
        DB::table('material_requisition_forms')->insert([
            $legacyRow(7, '2025-11-20 08:00:00'),
            $legacyRow(12, '2026-02-03 08:00:00'),
        ]);

        $filledCount = app(MerNumberGenerator::class)->backfillMissing();

        $this->assertSame(2, $filledCount);
        $this->assertSame('25-00007', MaterialRequisitionForm::find(7)->mer_number);
        $this->assertSame('26-00012', MaterialRequisitionForm::find(12)->mer_number);
        $this->assertSame('26-00013', $this->createMaterialRequisitionForm()->mer_number);
        $this->assertSame(0, app(MerNumberGenerator::class)->backfillMissing());
    }

    public function test_the_mrf_list_search_finds_an_mrf_by_mer_number(): void
    {
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-list']);
        $this->travelTo('2026-04-01 08:00:00');
        $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'project_name' => 'FIRST PROJECT']);
        $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'project_name' => 'SECOND PROJECT']);

        $this->get(route('fetchMaterialRequisitionRecords', ['project_name' => '26-00002']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('SECOND PROJECT')
            ->assertDontSee('FIRST PROJECT');
    }
}
