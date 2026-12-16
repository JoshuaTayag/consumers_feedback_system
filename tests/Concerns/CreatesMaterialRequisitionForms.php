<?php

namespace Tests\Concerns;

use App\Models\DataManagement\Municipality;
use App\Models\MaterialRequisitionForm;
use App\Models\MaterialRequisitionFormItems;
use App\Models\Pending;
use App\Models\Temporary\TempMaterialRequisitionFormItem;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormImageStorage;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

trait CreatesMaterialRequisitionForms
{
    protected function createMaterialRequisitionForm(array $attributes = []): MaterialRequisitionForm
    {
        $municipality = Municipality::factory()->create();

        $materialRequisitionForm = new MaterialRequisitionForm;
        $materialRequisitionForm->forceFill($attributes + [
            'project_name' => 'LINE EXTENSION',
            'district_id' => $municipality->district_id,
            'municipality_id' => $municipality->id,
            'status' => MaterialRequisitionForm::STATUS_PENDING,
            'requested_id' => User::factory()->create()->id,
            'requested_by' => now(),
            'approved_id' => User::factory()->create()->id,
            'area_id' => 1,
        ])->save();

        return $materialRequisitionForm->refresh();
    }

    protected function createMaterialRequisitionFormPending(MaterialRequisitionForm $materialRequisitionForm, string $transaction, int $recipientUserId, int $approvalStep = 1): Pending
    {
        return Pending::create([
            'transaction' => $transaction,
            'table_name' => 'material_requisition_forms',
            'url' => 'http://localhost',
            'table_id' => $materialRequisitionForm->id,
            'sender_user_id' => $materialRequisitionForm->requested_id,
            'recipient_user_id' => $recipientUserId,
            'approval_step' => $approvalStep,
            'status' => Pending::STATUS_PENDING,
        ]);
    }

    /** Points both MRF liquidation steps at real users; returns [confirmer, auditor]. */
    protected function configureLiquidationApprovers(): array
    {
        $confirmer = User::factory()->create();
        $auditor = User::factory()->create();

        config([
            'material_requisition_form.liquidation_approvers.confirmer_user_id' => $confirmer->id,
            'material_requisition_form.liquidation_approvers.auditor_user_id' => $auditor->id,
        ]);

        return [$confirmer, $auditor];
    }

    /** The Prism item and unit tables the MRF item descriptions come from. Safe to call twice. */
    protected function createPrismItemTable(): void
    {
        $prismSchema = Schema::connection('prismWarehouseConnection');

        if (! $prismSchema->hasTable('item')) {
            $prismSchema->create('item', function (Blueprint $table) {
                $table->id();
                $table->string('code')->nullable();
                $table->string('description')->nullable();
                $table->integer('unit_id')->nullable();
                $table->decimal('price', 12, 2)->nullable();
                $table->integer('total_quantity')->default(0);
                $table->integer('quantity_on_queue')->default(0);
            });
        }

        if (! $prismSchema->hasTable('unit')) {
            $prismSchema->create('unit', function (Blueprint $table) {
                $table->id();
                $table->string('name');
            });
        }
    }

    /** A Prism warehouse item; returns its id. */
    protected function createPrismItem(string $code = 'C-100', string $description = 'POLE, CONCRETE 35FT', float $price = 100): int
    {
        $this->createPrismItemTable();

        return DB::connection('prismWarehouseConnection')->table('item')->insertGetId([
            'code' => $code,
            'description' => $description,
            'price' => $price,
            'total_quantity' => 50,
        ]);
    }

    protected function addRequisitionItem(MaterialRequisitionForm $materialRequisitionForm, int $quantity = 5, ?int $prismItemId = null): MaterialRequisitionFormItems
    {
        return MaterialRequisitionFormItems::create([
            'material_requisition_form_id' => $materialRequisitionForm->id,
            'nea_code' => 'C-100',
            'item_id' => (string) ($prismItemId ?? $this->createPrismItem()),
            'quantity' => $quantity,
            'unit_cost' => 100,
        ]);
    }

    protected function addDraftItem(User $requester, int $quantity = 2): TempMaterialRequisitionFormItem
    {
        return TempMaterialRequisitionFormItem::create([
            'user_id' => $requester->id,
            'material_requisition_form_id' => 0,
            'nea_code' => 'C-100',
            'item_id' => (string) $this->createPrismItem(),
            'quantity' => $quantity,
            'unit_cost' => 100,
        ]);
    }

    /** Valid store/update input with a real address; the requester also gets one draft item. */
    protected function validMaterialRequisitionFormInput(User $requester, array $overrides = []): array
    {
        $municipality = Municipality::factory()->create();
        $this->addDraftItem($requester);

        return $overrides + [
            'project_name' => 'LINE EXTENSION',
            'approved_by' => User::factory()->create()->id,
            'area_id' => 1,
            'district' => $municipality->district_id,
            'municipality' => $municipality->id,
            'image_path' => [UploadedFile::fake()->image('before.jpg', 800, 600)],
        ];
    }

    /** Saves MRF photos in a temporary folder that is removed after the test. */
    protected function useTemporaryImageFolder(): string
    {
        $temporaryPublicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mrf-images-'.uniqid();
        $this->app->instance(MaterialRequisitionFormImageStorage::class, new MaterialRequisitionFormImageStorage($temporaryPublicPath));
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($temporaryPublicPath));

        return $temporaryPublicPath;
    }

    /** Points both CETD processing steps at users with the process permission; returns [request type assigner, processor]. */
    protected function configureProcessors(): array
    {
        Permission::findOrCreate('material-requisition-form-process', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $requestTypeAssigner = User::factory()->create();
        $processor = User::factory()->create();
        $requestTypeAssigner->givePermissionTo('material-requisition-form-process');
        $processor->givePermissionTo('material-requisition-form-process');

        config([
            'material_requisition_form.processors.request_type_assigner_user_id' => $requestTypeAssigner->id,
            'material_requisition_form.processors.processor_user_id' => $processor->id,
        ]);

        return [$requestTypeAssigner, $processor];
    }

    protected function waitingRowsFor(MaterialRequisitionForm $materialRequisitionForm, string $transaction = MaterialRequisitionFormPendingService::TRANSACTION_REQUEST)
    {
        return Pending::where('table_name', 'material_requisition_forms')
            ->where('table_id', $materialRequisitionForm->id)
            ->where('transaction', $transaction)
            ->waiting();
    }
}
