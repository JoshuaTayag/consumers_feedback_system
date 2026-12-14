<?php

namespace Tests\Feature\ChangeMeter;

use App\Enums\SmsTemplate;
use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestFees;
use App\Models\ChangeMeterRequestSlip;
use App\Models\DataManagement\Area;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\Feeder;
use App\Models\DataManagement\Municipality;
use App\Models\User;
use App\Services\M360SmsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class ChangeMeterRequestTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    private const ACCOUNT_NUMBER = '0101234567';

    private Area $area;

    private Feeder $feeder;

    private Municipality $municipality;

    private Barangay $barangay;

    private MockInterface $smsService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->area = Area::factory()->create();
        $this->feeder = Feeder::factory()->create(['area_id' => $this->area->id]);
        $this->municipality = Municipality::factory()->create();
        $this->barangay = Barangay::factory()->create(['municipality_id' => $this->municipality->id]);

        $this->createLegacyTables();

        $this->smsService = Mockery::mock(M360SmsService::class);
        $this->app->instance(M360SmsService::class, $this->smsService);
    }

    private function createLegacyTables(): void
    {
        Schema::connection('sqlSrvHousewiring')->create('Transaction Table', function (Blueprint $table) {
            $table->string('SCONo');
            $table->float('Kwhm Deposit')->nullable();
            $table->float('Calibration')->nullable();
            $table->float('VATPercentage')->nullable();
            $table->float('WireUnitCost')->nullable();
            $table->float('MeterSeal')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::connection('sqlSrvHousewiring')->create('Service Connect Table', function (Blueprint $table) {
            $table->string('SCONo');
            foreach (['Lastname', 'Firstname', 'ProcessDate', 'ConsumerType', 'MeterNo', 'Remarks', 'Qty', 'LogName', 'ContactNo', 'Location', 'Address', 'OwnerCP', 'Municipality', 'Brgy', 'Sitio'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::connection('sqlSrvBilling')->create('Consumers Table', function (Blueprint $table) {
            $table->string('Accnt No')->primary();
            $table->string('Serial No')->nullable();
            $table->string('Remarks')->nullable();
        });
    }

    private function createChangeMeterRequest(array $attributes = []): ChangeMeterRequest
    {
        $this->insertPlaceholderRow('change_meter_requests', $attributes + [
            'control_no' => 'CM-26-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'account_number' => self::ACCOUNT_NUMBER,
            'first_name' => 'JUAN',
            'last_name' => 'DELA CRUZ',
            'contact_no' => '09171234567',
            'area_id' => $this->area->id,
            'feeder_id' => $this->feeder->id,
            'municipality_id' => $this->municipality->id,
            'barangay_id' => $this->barangay->id,
            'old_meter_no' => 'OLD-METER-1',
            'status' => null,
            'created_by' => User::factory()->create()->id,
            'created_at' => now(),
        ]);

        return ChangeMeterRequest::query()->latest('id')->firstOrFail();
    }

    private function createContractor(int $status = 1): int
    {
        $this->insertPlaceholderRow('change_meter_contractors', ['first_name' => 'PEDRO', 'last_name' => 'REYES', 'status' => $status]);

        return (int) DB::table('change_meter_contractors')->max('id');
    }

    private function createSlip(int $status = ChangeMeterRequestSlip::STATUS_PENDING, ?int $changeMeterRequestId = null): ChangeMeterRequestSlip
    {
        $slip = ChangeMeterRequestSlip::create([
            'control_no' => 'CMS-'.fake()->unique()->numberBetween(1, 99999),
            'first_name' => 'JUAN',
            'last_name' => 'DELA CRUZ',
            'account_number' => self::ACCOUNT_NUMBER,
            'meter_no' => 'OLD-METER-1',
            'reason_for_change_meter' => 'BURNED METER',
            'requested_by' => 'SANTOS, ANA M.',
            'municipality_id' => $this->municipality->id,
            'barangay_id' => $this->barangay->id,
            'created_by' => User::factory()->create()->id,
        ]);

        $slip->forceFill(['status' => $status, 'change_meter_request_id' => $changeMeterRequestId])->save();

        return $slip->fresh();
    }

    private function validStoreInput(array $overrides = []): array
    {
        return $overrides + [
            'electric_service_detail' => self::ACCOUNT_NUMBER,
            'first_name' => 'JUAN',
            'last_name' => 'DELA CRUZ',
            'contact_no' => '09171234567',
            'area_id' => $this->area->id,
            'feeder_id' => $this->feeder->id,
            'municipality' => $this->municipality->id,
            'barangay' => $this->barangay->id,
            'consumer_type' => 'RESIDENTIAL',
            'old_meter' => 'OLD-METER-1',
            'process_date' => '2026-12-14',
            'meter_accessories' => 1500,
        ];
    }

    private function validUpdateInput(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'JUAN',
            'last_name' => 'DELA CRUZ',
            'area_id' => $this->area->id,
            'feeder_id' => $this->feeder->id,
            'municipality' => $this->municipality->id,
            'barangay' => $this->barangay->id,
            'consumer_type' => 'RESIDENTIAL',
            'old_meter' => 'OLD-METER-1',
            'process_date' => '2026-12-14',
        ];
    }

    private function postingInput(ChangeMeterRequest $changeMeterRequest, array $overrides = []): array
    {
        return $overrides + [
            'cm_id' => $changeMeterRequest->id,
            'status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED,
            'date_acted' => '2026-12-10',
            'time' => '09:30',
            'meter_no' => 'NEW-METER-9',
            'seal_no' => 'L5-1',
            'erc_seal' => 'ERC-1',
        ];
    }

    private function expectSms(SmsTemplate $template, int $times = 1): void
    {
        $this->smsService->shouldReceive('sendTemplate')
            ->times($times)
            ->withArgs(fn (array $recipients, SmsTemplate $sentTemplate) => $sentTemplate === $template)
            ->andReturn([]);
    }

    private function housewiringRow(string $tableName, string $controlNo): ?object
    {
        return DB::connection('sqlSrvHousewiring')->table($tableName)->where('SCONo', $controlNo)->first();
    }

    // ---------------------------------------------------------------- permissions

    public function test_guest_is_redirected_and_user_without_permission_is_forbidden(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();

        $this->get(route('viewCM', $changeMeterRequest->id))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions();
        $this->get(route('viewCM', $changeMeterRequest->id))->assertForbidden();
        $this->get(route('printChangeMeterRequest', $changeMeterRequest->id))->assertForbidden();
        $this->post(route('cmTransferOfDispatching'), ['cm_id' => $changeMeterRequest->id])->assertForbidden();
    }

    public function test_posting_and_resetting_need_their_own_permissions(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);

        $this->actingAsUserWithPermissions(['change-meter-request-edit', 'change-meter-request-dispatch']);

        $this->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest))->assertForbidden();
        $this->put(route('service_connect_order.change_meter.reset_status', $changeMeterRequest->id), ['reason' => 'x'])->assertForbidden();
        $this->assertSame(ChangeMeterRequest::STATUS_DISPATCHED, (int) $changeMeterRequest->fresh()->status);
    }

    public function test_opening_the_request_url_no_longer_archives_it(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        $this->actingAsUserWithPermissions(['change-meter-request-list', 'change-meter-request-delete']);

        $this->get('/change-meter-request/'.$changeMeterRequest->id)->assertRedirect(route('viewCM', $changeMeterRequest->id));

        $this->assertNotSoftDeleted($changeMeterRequest);
    }

    public function test_archiving_needs_the_delete_permission(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        $this->actingAsUserWithPermissions(['change-meter-request-list']);

        $this->delete(route('deleteCM', $changeMeterRequest->id))->assertForbidden();

        $this->assertNotSoftDeleted($changeMeterRequest);
    }

    // ---------------------------------------------------------------- create

    public function test_store_saves_the_request_fees_and_housewiring_record_then_sends_the_sms(): void
    {
        $this->expectSms(SmsTemplate::RequestReceived);
        $this->actingAsUserWithPermissions(['change-meter-request-create']);

        $this->post(route('storeCM'), $this->validStoreInput(['calibration_fee' => 300]))
            ->assertRedirect(route('indexCM'))
            ->assertSessionHas('success');

        $changeMeterRequest = ChangeMeterRequest::sole();
        $this->assertSame(self::ACCOUNT_NUMBER, $changeMeterRequest->account_number);
        $this->assertEqualsCanonicalizing(['meter_accessories', 'calibration_fee'], $changeMeterRequest->cmr_fees()->pluck('fees')->all());

        $transactionRow = $this->housewiringRow('Transaction Table', $changeMeterRequest->control_no);
        $this->assertEquals(1500, $transactionRow->{'Kwhm Deposit'});
        $this->assertEquals(300, $transactionRow->Calibration);
        $this->assertSame('RESIDENTIAL/ChangeMeter', $this->housewiringRow('Service Connect Table', $changeMeterRequest->control_no)->ConsumerType);
    }

    public function test_store_without_billed_fees_creates_no_housewiring_record(): void
    {
        $this->expectSms(SmsTemplate::RequestReceived);
        $this->actingAsUserWithPermissions(['change-meter-request-create']);

        $this->post(route('storeCM'), $this->validStoreInput(['meter_accessories' => 0, 'membership' => 50]));

        $changeMeterRequest = ChangeMeterRequest::sole();
        $this->assertSame(['membership'], $changeMeterRequest->cmr_fees()->pluck('fees')->all());
        $this->assertNull($this->housewiringRow('Transaction Table', $changeMeterRequest->control_no));
    }

    public function test_a_failed_sms_does_not_undo_the_saved_request(): void
    {
        $this->smsService->shouldReceive('sendTemplate')->once()->andThrow(new RuntimeException('SMS provider is down'));
        $this->actingAsUserWithPermissions(['change-meter-request-create']);

        $this->post(route('storeCM'), $this->validStoreInput())
            ->assertRedirect(route('indexCM'))
            ->assertSessionHas('success');

        $this->assertSame(1, ChangeMeterRequest::count());
    }

    public function test_a_failed_housewiring_write_saves_nothing_and_sends_no_sms(): void
    {
        $this->smsService->shouldNotReceive('sendTemplate');
        Schema::connection('sqlSrvHousewiring')->drop('Service Connect Table');
        $pendingSlip = $this->createSlip();
        $this->actingAsUserWithPermissions(['change-meter-request-create']);

        $this->from(route('createCM'))
            ->post(route('storeCM'), $this->validStoreInput(['request_slip_id' => $pendingSlip->id]))
            ->assertRedirect(route('createCM'))
            ->assertSessionHas('error');

        $this->assertSame(0, ChangeMeterRequest::count());
        $this->assertSame(0, ChangeMeterRequestFees::count());
        $this->assertSame(ChangeMeterRequestSlip::STATUS_PENDING, $pendingSlip->fresh()->status);
        $this->assertSame(0, DB::connection('sqlSrvHousewiring')->table('Transaction Table')->count());
    }

    public function test_store_is_refused_while_the_account_has_a_pending_or_dispatched_request(): void
    {
        $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->actingAsUserWithPermissions(['change-meter-request-create']);

        $this->post(route('storeCM'), $this->validStoreInput())->assertSessionHas('warning');

        $this->assertSame(1, ChangeMeterRequest::count());
    }

    public function test_accepting_a_pending_slip_links_it_to_the_new_request(): void
    {
        $this->expectSms(SmsTemplate::RequestReceived);
        $pendingSlip = $this->createSlip();
        $this->actingAsUserWithPermissions(['change-meter-request-create']);

        $this->post(route('storeCM'), $this->validStoreInput(['request_slip_id' => $pendingSlip->id]))
            ->assertRedirect(route('change-meter-request-slip.index'));

        $pendingSlip->refresh();
        $this->assertSame(ChangeMeterRequestSlip::STATUS_ACCEPTED, $pendingSlip->status);
        $this->assertSame(ChangeMeterRequest::sole()->id, (int) $pendingSlip->change_meter_request_id);
    }

    public function test_a_slip_that_is_no_longer_pending_cannot_be_accepted(): void
    {
        $this->smsService->shouldNotReceive('sendTemplate');
        $rejectedSlip = $this->createSlip(ChangeMeterRequestSlip::STATUS_REJECTED);
        $this->actingAsUserWithPermissions(['change-meter-request-create']);

        $this->post(route('storeCM'), $this->validStoreInput(['request_slip_id' => $rejectedSlip->id]))
            ->assertRedirect(route('change-meter-request-slip.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, ChangeMeterRequest::count());
        $this->assertSame(ChangeMeterRequestSlip::STATUS_REJECTED, $rejectedSlip->fresh()->status);
    }

    // ---------------------------------------------------------------- edit

    public function test_a_dispatched_request_cannot_be_edited(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED, 'crew' => $this->createContractor()]);
        $this->actingAsUserWithPermissions(['change-meter-request-edit']);

        $this->get(route('editCM', $changeMeterRequest->id))->assertRedirect(route('indexCM'));
        $this->put(route('updateCM', $changeMeterRequest->id), $this->validUpdateInput(['first_name' => 'CHANGED']))
            ->assertRedirect(route('indexCM'))
            ->assertSessionHas('warning');

        $changeMeterRequest->refresh();
        $this->assertSame('JUAN', $changeMeterRequest->first_name);
        $this->assertSame(ChangeMeterRequest::STATUS_DISPATCHED, (int) $changeMeterRequest->status);
        $this->assertNotNull($changeMeterRequest->crew);
    }

    public function test_update_keeps_the_housewiring_record_in_step_with_the_billed_fees(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        ChangeMeterRequestFees::create(['cm_control_no' => $changeMeterRequest->id, 'fees' => 'meter_accessories', 'amount' => 1500]);
        ChangeMeterRequestFees::create(['cm_control_no' => $changeMeterRequest->id, 'fees' => 'membership', 'amount' => 50]);
        $this->actingAsUserWithPermissions(['change-meter-request-edit']);

        // Changing the meter accessories amount and removing an unrelated fee
        $this->put(route('updateCM', $changeMeterRequest->id), $this->validUpdateInput(['meter_accessories' => 1800, 'membership' => 0]))
            ->assertRedirect(route('indexCM'));

        $this->assertEquals(1800, $this->housewiringRow('Transaction Table', $changeMeterRequest->control_no)->{'Kwhm Deposit'});
        $this->assertNotNull($this->housewiringRow('Service Connect Table', $changeMeterRequest->control_no));
        $this->assertSame(['meter_accessories'], $changeMeterRequest->cmr_fees()->pluck('fees')->all());

        // Removing the last billed fee removes the Housewiring record
        $this->put(route('updateCM', $changeMeterRequest->id), $this->validUpdateInput(['meter_accessories' => 0]));

        $this->assertNull($this->housewiringRow('Transaction Table', $changeMeterRequest->control_no));
        $this->assertNull($this->housewiringRow('Service Connect Table', $changeMeterRequest->control_no));
    }

    public function test_update_accepts_the_meter_number_already_saved_on_its_own_housewiring_record(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        ChangeMeterRequestFees::create(['cm_control_no' => $changeMeterRequest->id, 'fees' => 'meter_accessories', 'amount' => 1500]);
        DB::connection('sqlSrvHousewiring')->table('Service Connect Table')->insert(['SCONo' => $changeMeterRequest->control_no, 'MeterNo' => 'MTR-500']);
        DB::connection('sqlSrvHousewiring')->table('Service Connect Table')->insert(['SCONo' => 'CM-26-99999', 'MeterNo' => 'MTR-600']);
        $this->actingAsUserWithPermissions(['change-meter-request-edit']);

        $this->put(route('updateCM', $changeMeterRequest->id), $this->validUpdateInput(['meter_no' => 'MTR-500', 'meter_accessories' => 1500]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('indexCM'));

        $this->put(route('updateCM', $changeMeterRequest->id), $this->validUpdateInput(['meter_no' => 'MTR-600']))
            ->assertSessionHasErrors('meter_no');
    }

    // ---------------------------------------------------------------- posting

    public function test_posting_completed_updates_billing_and_history_then_sends_the_sms(): void
    {
        $this->expectSms(SmsTemplate::RequestCompleted);
        DB::connection('sqlSrvBilling')->table('Consumers Table')->insert(['Accnt No' => self::ACCOUNT_NUMBER, 'Serial No' => 'OLD-METER-1', 'Remarks' => 'EXISTING']);
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->actingAsUserWithPermissions(['change-meter-request-post']);

        $this->from(route('indexCM'))
            ->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest))
            ->assertRedirect(route('indexCM'))
            ->assertSessionHas('success');

        $changeMeterRequest->refresh();
        $this->assertSame(ChangeMeterRequest::STATUS_ACTED_COMPLETED, (int) $changeMeterRequest->status);
        $this->assertSame('NEW-METER-9', $changeMeterRequest->new_meter_no);
        $this->assertSame('2026-12-10 09:30', $changeMeterRequest->date_time_acted->format('Y-m-d H:i'));

        $billingConsumer = DB::connection('sqlSrvBilling')->table('Consumers Table')->where('Accnt No', self::ACCOUNT_NUMBER)->first();
        $this->assertSame('NEW-METER-9', $billingConsumer->{'Serial No'});
        $this->assertSame('EXISTING| OM: OLD-METER-1 DI: 12/10/26', $billingConsumer->Remarks);
        $this->assertDatabaseHas('posted_meters_history', ['sco_no' => $changeMeterRequest->control_no, 'new_meter_no' => 'NEW-METER-9', 'leyeco_seal_no' => 'L5-1']);
    }

    public function test_a_completed_request_cannot_be_posted_again(): void
    {
        $this->smsService->shouldNotReceive('sendTemplate');
        DB::connection('sqlSrvBilling')->table('Consumers Table')->insert(['Accnt No' => self::ACCOUNT_NUMBER, 'Serial No' => 'NEW-METER-9', 'Remarks' => 'ONCE']);
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'new_meter_no' => 'NEW-METER-9']);
        $this->actingAsUserWithPermissions(['change-meter-request-post']);

        $this->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest, ['meter_no' => 'OTHER-METER']))
            ->assertSessionHas('error');

        $this->assertSame('NEW-METER-9', $changeMeterRequest->fresh()->new_meter_no);
        $this->assertSame('ONCE', DB::connection('sqlSrvBilling')->table('Consumers Table')->value('Remarks'));
        $this->assertSame(0, DB::table('posted_meters_history')->count());
    }

    public function test_posting_validates_status_date_and_meter_number(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->actingAsUserWithPermissions(['change-meter-request-post']);

        $this->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest, ['status' => 3]))->assertSessionHasErrors('status');
        $this->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest, ['date_acted' => '', 'time' => '']))->assertSessionHasErrors(['date_acted', 'time']);
        $this->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest, ['meter_no' => '']))->assertSessionHasErrors('meter_no');
        $this->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest, ['crew' => 999]))->assertSessionHasErrors('crew');

        $this->assertSame(ChangeMeterRequest::STATUS_DISPATCHED, (int) $changeMeterRequest->fresh()->status);
    }

    public function test_posting_not_completed_does_not_touch_billing(): void
    {
        $this->smsService->shouldNotReceive('sendTemplate');
        DB::connection('sqlSrvBilling')->table('Consumers Table')->insert(['Accnt No' => self::ACCOUNT_NUMBER, 'Serial No' => 'OLD-METER-1', 'Remarks' => 'EXISTING']);
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->actingAsUserWithPermissions(['change-meter-request-post']);

        $this->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest, ['status' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED, 'meter_no' => '', 'crew_remarks' => 'CONSUMER NOT HOME']))
            ->assertSessionHas('success');

        $this->assertSame(ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED, (int) $changeMeterRequest->fresh()->status);
        $this->assertSame('OLD-METER-1', DB::connection('sqlSrvBilling')->table('Consumers Table')->value('Serial No'));
        $this->assertSame(0, DB::table('posted_meters_history')->count());
    }

    public function test_a_failed_billing_write_leaves_the_request_unposted(): void
    {
        $this->smsService->shouldNotReceive('sendTemplate');
        Schema::connection('sqlSrvBilling')->drop('Consumers Table');
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->actingAsUserWithPermissions(['change-meter-request-post']);

        $this->post(route('meterPostingCM'), $this->postingInput($changeMeterRequest))->assertSessionHas('error');

        $changeMeterRequest->refresh();
        $this->assertSame(ChangeMeterRequest::STATUS_DISPATCHED, (int) $changeMeterRequest->status);
        $this->assertNull($changeMeterRequest->new_meter_no);
    }

    // ---------------------------------------------------------------- archive

    public function test_archiving_a_pending_request_puts_its_slip_back_to_pending(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        $acceptedSlip = $this->createSlip(ChangeMeterRequestSlip::STATUS_ACCEPTED, $changeMeterRequest->id);
        DB::connection('sqlSrvHousewiring')->table('Transaction Table')->insert(['SCONo' => $changeMeterRequest->control_no]);
        $this->actingAsUserWithPermissions(['change-meter-request-delete']);

        $this->delete(route('deleteCM', $changeMeterRequest->id))->assertRedirect(route('indexCM'));

        $this->assertSoftDeleted($changeMeterRequest);
        $acceptedSlip->refresh();
        $this->assertSame(ChangeMeterRequestSlip::STATUS_PENDING, $acceptedSlip->status);
        $this->assertNull($acceptedSlip->change_meter_request_id);
        $this->assertNotNull($this->housewiringRow('Transaction Table', $changeMeterRequest->control_no)->deleted_at);
    }

    public function test_a_completed_request_cannot_be_archived(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED]);
        $this->actingAsUserWithPermissions(['change-meter-request-delete']);

        $this->delete(route('deleteCM', $changeMeterRequest->id))->assertSessionHas('error');

        $this->assertNotSoftDeleted($changeMeterRequest);
    }

    // ---------------------------------------------------------------- dispatch and transfer

    public function test_dispatch_needs_an_active_crew_and_a_pending_request(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        $inactiveCrewId = $this->createContractor(status: 0);
        $this->actingAsUserWithPermissions(['change-meter-request-dispatch']);

        $this->post(route('cmDispatching'), ['cm_id' => $changeMeterRequest->id, 'crew_dispatched' => $inactiveCrewId])
            ->assertSessionHasErrors('crew_dispatched');
        $this->assertNull($changeMeterRequest->fresh()->status);

        $completedRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'account_number' => '0109999999']);
        $this->post(route('cmDispatching'), ['cm_id' => $completedRequest->id, 'crew_dispatched' => $this->createContractor()])
            ->assertSessionHas('error');
        $this->assertSame(ChangeMeterRequest::STATUS_ACTED_COMPLETED, (int) $completedRequest->fresh()->status);
    }

    public function test_dispatch_saves_then_sends_the_sms(): void
    {
        $this->expectSms(SmsTemplate::FieldPersonnelDispatched);
        $changeMeterRequest = $this->createChangeMeterRequest();
        $crewId = $this->createContractor();
        $this->actingAsUserWithPermissions(['change-meter-request-dispatch']);

        $this->post(route('cmDispatching'), ['cm_id' => $changeMeterRequest->id, 'crew_dispatched' => $crewId])
            ->assertSessionHas('success');

        $changeMeterRequest->refresh();
        $this->assertSame(ChangeMeterRequest::STATUS_DISPATCHED, (int) $changeMeterRequest->status);
        $this->assertSame($crewId, (int) $changeMeterRequest->crew);
        $this->assertNotNull($changeMeterRequest->dispatched_date);
    }

    public function test_only_a_dispatched_request_can_be_transferred(): void
    {
        $newCrewId = $this->createContractor();
        $pendingRequest = $this->createChangeMeterRequest();
        $dispatchedRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED, 'crew' => $this->createContractor(), 'account_number' => '0109999999']);
        $this->actingAsUserWithPermissions(['change-meter-request-dispatch']);

        $this->post(route('cmTransferOfDispatching'), ['cm_id' => $pendingRequest->id, 'crew_dispatched_to' => $newCrewId])
            ->assertSessionHas('error');
        $this->assertNull($pendingRequest->fresh()->crew);

        $this->post(route('cmTransferOfDispatching'), ['cm_id' => $dispatchedRequest->id, 'crew_dispatched_to' => $newCrewId])
            ->assertSessionHas('success');
        $this->assertSame($newCrewId, (int) $dispatchedRequest->fresh()->crew);
    }

    // ---------------------------------------------------------------- reset status

    public function test_reset_puts_the_old_meter_back_on_billing_with_the_reset_date(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14));
        DB::connection('sqlSrvBilling')->table('Consumers Table')->insert(['Accnt No' => self::ACCOUNT_NUMBER, 'Serial No' => 'NEW-METER-9', 'Remarks' => 'EXISTING| OM: OLD-METER-1 DI: 12/10/26']);
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'new_meter_no' => 'NEW-METER-9']);
        $this->insertPlaceholderRow('posted_meters_history', ['sco_no' => $changeMeterRequest->control_no, 'new_meter_no' => 'NEW-METER-9', 'account_no' => self::ACCOUNT_NUMBER]);
        $this->actingAsUserWithPermissions(['change-meter-request-reset-status']);

        $this->put(route('service_connect_order.change_meter.reset_status', $changeMeterRequest->id), [
            'reason' => 'The new meter was installed on the wrong account and must be posted again.',
        ])->assertSessionHas('success');

        $changeMeterRequest->refresh();
        $this->assertSame(ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED, (int) $changeMeterRequest->status);

        $billingConsumer = DB::connection('sqlSrvBilling')->table('Consumers Table')->where('Accnt No', self::ACCOUNT_NUMBER)->first();
        $this->assertSame('OLD-METER-1', $billingConsumer->{'Serial No'});
        $this->assertSame('EXISTING| OM: OLD-METER-1 DI: 12/10/26| OM: NEW-METER-9 DI: 12/14/26', $billingConsumer->Remarks);
        $this->assertSame(0, DB::table('posted_meters_history')->count());
    }

    public function test_only_a_completed_request_can_be_reset(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->actingAsUserWithPermissions(['change-meter-request-reset-status']);

        $this->put(route('service_connect_order.change_meter.reset_status', $changeMeterRequest->id), [
            'reason' => 'This reason has more than ten words so only the status rule can fail here.',
        ])->assertSessionHas('error');

        $this->assertSame(ChangeMeterRequest::STATUS_DISPATCHED, (int) $changeMeterRequest->fresh()->status);
    }
}
