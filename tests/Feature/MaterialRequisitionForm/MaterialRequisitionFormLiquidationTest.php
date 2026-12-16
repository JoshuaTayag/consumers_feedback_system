<?php

namespace Tests\Feature\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesMaterialRequisitionForms;
use Tests\DatabaseTestCase;

class MaterialRequisitionFormLiquidationTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesMaterialRequisitionForms;

    private function liquidationInput(array $usedQuantities, array $overrides = []): array
    {
        return $overrides + [
            'used_quantity' => $usedQuantities,
            'date_acted' => '2026-12-01',
            'date_finished' => '2026-12-02',
            'lineman' => 'J. DELA CRUZ',
            'image_path' => [UploadedFile::fake()->image('after.jpg', 800, 600)],
        ];
    }

    public function test_only_the_requester_can_liquidate_and_only_when_for_liquidation(): void
    {
        $this->configureLiquidationApprovers();
        $this->useTemporaryImageFolder();
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create']);

        $someoneElsesForm = $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_FOR_LIQUIDATION]);
        $item = $this->addRequisitionItem($someoneElsesForm);
        $this->put(route('mrfLiquidationCreate', $someoneElsesForm), $this->liquidationInput([$item->id => 1]))->assertForbidden();

        $approvedForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'status' => MaterialRequisitionForm::STATUS_APPROVED]);
        $item = $this->addRequisitionItem($approvedForm);
        $this->get(route('mrfLiquidate', $approvedForm))->assertForbidden();
        $this->put(route('mrfLiquidationCreate', $approvedForm), $this->liquidationInput([$item->id => 1]))->assertForbidden();

        $this->assertSame(MaterialRequisitionForm::STATUS_FOR_LIQUIDATION, (int) $someoneElsesForm->fresh()->status);
        $this->assertSame(MaterialRequisitionForm::STATUS_APPROVED, (int) $approvedForm->fresh()->status);
    }

    public function test_used_quantities_must_cover_every_item_and_not_exceed_the_request(): void
    {
        $this->configureLiquidationApprovers();
        $this->useTemporaryImageFolder();
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create']);
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'status' => MaterialRequisitionForm::STATUS_FOR_LIQUIDATION]);
        $firstItem = $this->addRequisitionItem($materialRequisitionForm, 5);
        $secondItem = $this->addRequisitionItem($materialRequisitionForm, 3);

        $this->put(route('mrfLiquidationCreate', $materialRequisitionForm), $this->liquidationInput([$firstItem->id => 6, $secondItem->id => 1]))
            ->assertSessionHasErrors('used_quantity.'.$firstItem->id);
        $this->put(route('mrfLiquidationCreate', $materialRequisitionForm), $this->liquidationInput([$firstItem->id => 5]))
            ->assertSessionHasErrors('used_quantity');
        $this->put(route('mrfLiquidationCreate', $materialRequisitionForm), $this->liquidationInput([$firstItem->id => 5, $secondItem->id => 0], ['date_finished' => '2026-11-30']))
            ->assertSessionHasErrors('date_finished');
        $this->assertSame(MaterialRequisitionForm::STATUS_FOR_LIQUIDATION, (int) $materialRequisitionForm->fresh()->status);

        $this->put(route('mrfLiquidationCreate', $materialRequisitionForm), $this->liquidationInput([$firstItem->id => 5, $secondItem->id => 0]))
            ->assertSessionHasNoErrors();

        $materialRequisitionForm->refresh();
        $this->assertSame(MaterialRequisitionForm::STATUS_LIQUIDATED, (int) $materialRequisitionForm->status);
        $this->assertSame(5, (int) $firstItem->fresh()->liquidation_quantity);
        $this->assertSame(0, (int) $secondItem->fresh()->liquidation_quantity);
        $this->assertSame(1, $materialRequisitionForm->images()->where('type', MaterialRequisitionForm::IMAGE_AFTER)->count());
    }

    public function test_mcrt_details_come_from_prism_and_need_a_login(): void
    {
        $this->createPrismItemTable();
        $warehouseSchema = Schema::connection('prismWarehouseConnection');
        // Prism ids are GUIDs.
        $warehouseSchema->create('mcrt', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('mcrt_number');
            $table->date('mcrt_date')->nullable();
            $table->uuid('returned_by_id')->nullable();
            $table->string('note')->nullable();
        });
        $warehouseSchema->create('mcrt_item', function (Blueprint $table) {
            $table->id();
            $table->uuid('mcrt_id');
            $table->integer('item_id');
            $table->decimal('quantity', 10, 2);
        });
        Schema::connection('prismSystemConnection')->create('employee', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('lastname');
            $table->string('firstname');
            $table->string('middlename')->nullable();
        });
        $employeeId = (string) Str::uuid();
        $mcrtId = (string) Str::uuid();
        DB::connection('prismSystemConnection')->table('employee')->insert(['id' => $employeeId, 'lastname' => 'SANTOS', 'firstname' => 'Maria', 'middlename' => 'Reyes']);
        DB::connection('prismWarehouseConnection')->table('mcrt')->insert(['id' => $mcrtId, 'mcrt_number' => 'MCRT-26-001', 'mcrt_date' => '2026-12-01', 'returned_by_id' => $employeeId, 'note' => 'Leftover wire']);
        $itemId = $this->createPrismItem('W-1', 'WIRE, ACSR #2');
        DB::connection('prismWarehouseConnection')->table('mcrt_item')->insert(['mcrt_id' => $mcrtId, 'item_id' => $itemId, 'quantity' => 12]);

        $this->getJson(route('fetchMcrtDetails', 'MCRT-26-001'))->assertUnauthorized();

        $this->actingAsUserWithPermissions(['material-requisition-form-create']);
        $this->getJson(route('fetchMcrtDetails', 'MCRT-26-001'))
            ->assertOk()
            ->assertJson([
                'number' => 'MCRT-26-001',
                'note' => 'Leftover wire',
                'items' => [['code' => 'W-1', 'description' => 'WIRE, ACSR #2', 'quantity' => 12]],
            ])
            ->assertJsonPath('returned_by', fn (?string $name) => str_contains((string) $name, 'SANTOS'));
        $this->getJson(route('fetchMcrtDetails', 'NOPE'))->assertNotFound();
    }
}
