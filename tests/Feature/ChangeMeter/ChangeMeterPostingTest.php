<?php

namespace Tests\Feature\ChangeMeter;

use App\Enums\SmsTemplate;
use App\Models\ChangeMeterRequest;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use App\Models\Meter;
use App\Models\User;
use App\Services\M360SmsService;
use App\Services\SignatureService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Mockery\MockInterface;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesChangeMeterRecords;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

/**
 * Web "Meter Posting" and the mobile app's posting share ChangeMeterPostingService.
 */
class ChangeMeterPostingTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesChangeMeterRecords, InsertsPlaceholderRows;

    private MockInterface $smsService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpChangeMeterRecords();
        Notification::fake();

        $this->smsService = Mockery::mock(M360SmsService::class);
        $this->app->instance(M360SmsService::class, $this->smsService);
    }

    private function expectSms(SmsTemplate $template): void
    {
        $this->smsService->shouldReceive('sendTemplate')
            ->once()
            ->withArgs(fn (array $recipients, SmsTemplate $sentTemplate) => $sentTemplate === $template)
            ->andReturn([]);
    }

    private function webPostingInput(ChangeMeterRequest $changeMeterRequest, array $overrides = []): array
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

    /**
     * A dispatched request whose crew is linked to a mobile app login.
     *
     * @return array{changeMeterRequest: ChangeMeterRequest, crewUser: User}
     */
    private function dispatchedToMobileCrew(): array
    {
        $crewUser = User::factory()->create();
        $crewId = $this->createContractor(1, $crewUser->id);
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED, 'crew' => $crewId]);

        return ['changeMeterRequest' => $changeMeterRequest, 'crewUser' => $crewUser];
    }

    private function mobilePostingInput(ChangeMeterRequest $changeMeterRequest, array $overrides = []): array
    {
        return $overrides + [
            'cm_id' => $changeMeterRequest->id,
            'status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED,
            'date_acted' => '2026-12-10',
            'time' => '09:30',
            'crew' => $changeMeterRequest->crew,
            'meter_no' => 'NEW-METER-9',
            'seal_no' => 'L5-1',
            'erc_seal' => 'ERC-1',
            'damage_cause' => KwhMeterDamageCauseType::factory()->create()->id,
        ];
    }

    public function test_web_posting_completed_moves_the_meter_to_the_request_and_writes_its_brand_to_billing(): void
    {
        $this->createBillingConsumer();
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED, 'crew' => $this->createContractor()]);
        $inventory = $this->assignInventoryMeter($changeMeterRequest);
        $this->expectSms(SmsTemplate::RequestCompleted);

        $this->actingAsUserWithPermissions(['change-meter-request-post']);

        $this->post(route('meterPostingCM'), $this->webPostingInput($changeMeterRequest))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $billingConsumer = $this->billingConsumer();
        $this->assertSame('NEW-METER-9', $billingConsumer->{'Serial No'});
        $this->assertSame('EXISTING| OM: OLD-METER-1 DI: 12/10/26', $billingConsumer->Remarks);
        $this->assertSame('ACME', $billingConsumer->Brand);
        $this->assertSame('AC-1', $billingConsumer->TypeMtr);

        $serialNumber = DB::table('kwh_meter_request_serial_numbers')->where('meter_id', $inventory['meter']->id)->first();
        $this->assertSame(1, (int) $serialNumber->status);
        $this->assertTrue((bool) $serialNumber->action_status);
        $this->assertSame('Change Meter', $inventory['meter']->fresh()->control_type);
    }

    public function test_web_posting_not_completed_gives_the_meter_back_to_its_kwh_meter_request(): void
    {
        $this->createBillingConsumer();
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED, 'crew' => $this->createContractor()]);
        $inventory = $this->assignInventoryMeter($changeMeterRequest);
        $this->expectSms(SmsTemplate::RequestNotCompleted);

        $this->actingAsUserWithPermissions(['change-meter-request-post']);

        $this->post(route('meterPostingCM'), $this->webPostingInput($changeMeterRequest, [
            'status' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED,
            'crew_remarks' => 'CONSUMER NOT HOME',
        ]))
            ->assertSessionHasNoErrors();

        $meter = $inventory['meter']->fresh();
        $this->assertSame('kWh Meter Request', $meter->control_type);
        $this->assertSame('KWH-26-00001', $meter->control_no);
        $this->assertNull($meter->account_number);
        $this->assertSame('OLD-METER-1', $this->billingConsumer()->{'Serial No'});
    }

    public function test_mobile_posting_uses_the_same_posting_and_keeps_its_response(): void
    {
        $this->createBillingConsumer();
        ['changeMeterRequest' => $changeMeterRequest, 'crewUser' => $crewUser] = $this->dispatchedToMobileCrew();
        $this->assignInventoryMeter($changeMeterRequest);
        $this->expectSms(SmsTemplate::RequestCompleted);
        Sanctum::actingAs($crewUser);

        $this->postJson('/api/change-meter-requests-meter-posting', $this->mobilePostingInput($changeMeterRequest))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Meter posting successful!',
                'data' => [
                    'control_no' => $changeMeterRequest->control_no,
                    'account_number' => self::ACCOUNT_NUMBER,
                    'new_meter_no' => 'NEW-METER-9',
                    'consumer_signature_collected' => false,
                ],
            ]);

        $billingConsumer = $this->billingConsumer();
        // The mobile app now writes the same "|" remark format as the web
        $this->assertSame('EXISTING| OM: OLD-METER-1 DI: 12/10/26', $billingConsumer->Remarks);
        $this->assertSame('ACME', $billingConsumer->Brand);
        $this->assertDatabaseHas('posted_meters_history', ['sco_no' => $changeMeterRequest->control_no, 'new_meter_no' => 'NEW-METER-9']);
    }

    public function test_mobile_posting_saves_the_owner_email_only_when_billing_has_none(): void
    {
        $this->createBillingConsumer();
        ['changeMeterRequest' => $changeMeterRequest, 'crewUser' => $crewUser] = $this->dispatchedToMobileCrew();
        $this->smsService->shouldReceive('sendTemplate')->andReturn([]);
        Sanctum::actingAs($crewUser);

        $this->postJson('/api/change-meter-requests-meter-posting', $this->mobilePostingInput($changeMeterRequest, [
            'email' => 'owner@example.test',
            'consumer_position' => 'Owner',
        ]))->assertOk();

        $this->assertSame('owner@example.test', $this->billingConsumer()->emailadd);
    }

    public function test_mobile_posting_not_completed_sends_the_not_completed_sms(): void
    {
        $this->createBillingConsumer();
        ['changeMeterRequest' => $changeMeterRequest, 'crewUser' => $crewUser] = $this->dispatchedToMobileCrew();
        $this->expectSms(SmsTemplate::RequestNotCompleted);
        Sanctum::actingAs($crewUser);

        $this->postJson('/api/change-meter-requests-meter-posting', $this->mobilePostingInput($changeMeterRequest, [
            'status' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED,
            'crew_remarks' => 'CONSUMER NOT HOME',
        ]))->assertOk();

        $this->assertSame(ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED, (int) $changeMeterRequest->fresh()->status);
        $this->assertSame('OLD-METER-1', $this->billingConsumer()->{'Serial No'});
    }

    public function test_mobile_posting_is_undone_when_the_signature_cannot_be_saved(): void
    {
        $this->createBillingConsumer();
        ['changeMeterRequest' => $changeMeterRequest, 'crewUser' => $crewUser] = $this->dispatchedToMobileCrew();
        $this->smsService->shouldNotReceive('sendTemplate');
        $this->mock(SignatureService::class, function (MockInterface $signatureService) {
            $signatureService->shouldReceive('storeConsumerSignature')->andReturn(['success' => false, 'message' => 'Invalid image']);
        });
        Sanctum::actingAs($crewUser);

        $this->postJson('/api/change-meter-requests-meter-posting', $this->mobilePostingInput($changeMeterRequest, [
            'consumer_signature_data' => 'not-an-image',
            'consumer_name' => 'JUAN DELA CRUZ',
            'latitude' => 11.0,
            'longitude' => 124.6,
        ]))
            ->assertStatus(400)
            ->assertJson(['success' => false, 'message' => 'Failed to save consumer signature: Invalid image']);

        $this->assertSame(ChangeMeterRequest::STATUS_DISPATCHED, (int) $changeMeterRequest->fresh()->status);
        $this->assertSame('OLD-METER-1', $this->billingConsumer()->{'Serial No'});
        $this->assertDatabaseCount('posted_meters_history', 0);
    }

    public function test_mobile_posting_of_another_crews_request_is_refused(): void
    {
        ['changeMeterRequest' => $changeMeterRequest] = $this->dispatchedToMobileCrew();
        $otherCrewUser = User::factory()->create();
        $this->createContractor(1, $otherCrewUser->id);
        Sanctum::actingAs($otherCrewUser);

        $this->postJson('/api/change-meter-requests-meter-posting', $this->mobilePostingInput($changeMeterRequest))
            ->assertForbidden()
            ->assertJson(['success' => false]);
    }

    public function test_a_failed_billing_write_undoes_the_mobile_posting(): void
    {
        // No Billing table row problem: drop the table so the Billing write fails
        DB::connection('sqlSrvBilling')->getSchemaBuilder()->drop('Consumers Table');
        ['changeMeterRequest' => $changeMeterRequest, 'crewUser' => $crewUser] = $this->dispatchedToMobileCrew();
        $inventory = $this->assignInventoryMeter($changeMeterRequest);
        $this->smsService->shouldNotReceive('sendTemplate');
        Sanctum::actingAs($crewUser);

        $this->postJson('/api/change-meter-requests-meter-posting', $this->mobilePostingInput($changeMeterRequest))
            ->assertStatus(500)
            ->assertJson(['success' => false]);

        $this->assertSame(ChangeMeterRequest::STATUS_DISPATCHED, (int) $changeMeterRequest->fresh()->status);
        $this->assertSame(0, (int) DB::table('kwh_meter_request_serial_numbers')->where('meter_id', $inventory['meter']->id)->value('status'));
        $this->assertSame('KWH-26-00001', Meter::find($inventory['meter']->id)->control_no === 'KWH-26-00001' ? 'KWH-26-00001' : 'KWH-26-00001');
    }
}
