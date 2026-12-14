<?php

namespace Tests\Feature\ChangeMeter;

use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestSlip;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use App\Models\DataManagement\Municipality;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class ChangeMeterRequestSlipTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    private Municipality $municipality;

    private Barangay $barangay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->municipality = Municipality::factory()->create();
        $this->barangay = Barangay::factory()->create(['municipality_id' => $this->municipality->id]);
        KwhMeterDamageCauseType::factory()->create(['name' => 'BURNED METER']);
    }

    private function createSlip(array $attributes = []): ChangeMeterRequestSlip
    {
        $slip = ChangeMeterRequestSlip::create($attributes + [
            'control_no' => 'CMS-'.fake()->unique()->numberBetween(1, 99999),
            'first_name' => 'JUAN',
            'last_name' => 'DELA CRUZ',
            'account_number' => '1234567890',
            'meter_no' => 'MTR-1',
            'reason_for_change_meter' => 'BURNED METER',
            'requested_by' => 'SANTOS, ANA M.',
            'municipality_id' => $this->municipality->id,
            'barangay_id' => $this->barangay->id,
            'sitio' => 'PUROK 1',
            'created_by' => User::factory()->create()->id,
        ]);

        if (array_key_exists('status', $attributes)) {
            $slip->forceFill(['status' => $attributes['status']])->save();
        }

        return $slip->fresh();
    }

    private function createChangeMeterRequest(string $accountNumber, ?int $status): int
    {
        $this->insertPlaceholderRow('change_meter_requests', [
            'account_number' => $accountNumber,
            'status' => $status,
            'control_no' => 'CM-'.fake()->unique()->numberBetween(1, 99999),
        ]);

        return (int) DB::table('change_meter_requests')->max('id');
    }

    private function validSlipInput(array $overrides = []): array
    {
        return $overrides + [
            'account_number' => '1234567890',
            'first_name' => 'JUAN',
            'last_name' => 'DELA CRUZ',
            'contact_no' => '09171234567',
            'municipality_id' => $this->municipality->id,
            'barangay_id' => $this->barangay->id,
            'sitio' => 'PUROK 1',
            'meter_no' => 'MTR-1',
            'requested_by' => 'SANTOS, ANA M.',
            'damage_cause' => 'BURNED METER',
        ];
    }

    public function test_guest_is_redirected_and_user_without_permission_is_forbidden(): void
    {
        $this->get(route('change-meter-request-slip.index'))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions();
        $this->get(route('change-meter-request-slip.index'))->assertForbidden();
    }

    public function test_index_lists_searches_filters_and_counts_by_status(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-request-slip-list']);
        $this->createSlip(['control_no' => 'CMS-PENDING', 'last_name' => 'PENDINGPERSON']);
        $this->createSlip(['control_no' => 'CMS-REJECTED', 'last_name' => 'REJECTEDPERSON', 'account_number' => '999', 'status' => ChangeMeterRequestSlip::STATUS_REJECTED]);

        $this->get(route('change-meter-request-slip.index'))->assertOk()->assertSee('PENDINGPERSON')->assertSee('REJECTEDPERSON');
        $this->get(route('change-meter-request-slip.search', ['search' => 'PENDINGPERSON']))->assertOk()->assertSee('PENDINGPERSON')->assertDontSee('REJECTEDPERSON');
        $this->get(route('change-meter-request-slip.search', ['status' => ChangeMeterRequestSlip::STATUS_REJECTED]))->assertOk()->assertSee('REJECTEDPERSON')->assertDontSee('PENDINGPERSON');

        $response = $this->get(route('change-meter-request-slip.index'));
        $this->assertSame(1, $response->viewData('slipStatusCounts')['total']['pending']);
        $this->assertSame(1, $response->viewData('slipStatusCounts')['today']['rejected']);
        $this->assertSame(0, $response->viewData('slipStatusCounts')['total']['accepted']);
    }

    public function test_store_creates_a_pending_slip_with_the_damage_cause_as_reason(): void
    {
        $user = $this->actingAsUserWithPermissions(['change-meter-request-slip-create']);

        $this->post(route('change-meter-request-slip.store'), $this->validSlipInput())
            ->assertRedirect(route('change-meter-request-slip.index'))
            ->assertSessionHasNoErrors();

        $slip = ChangeMeterRequestSlip::sole();
        $this->assertSame('BURNED METER', $slip->reason_for_change_meter);
        $this->assertSame($user->id, (int) $slip->created_by);
        $this->assertStringStartsWith('CMS', $slip->control_no);
        $this->assertTrue($slip->isPending());
    }

    public function test_store_rejects_a_barangay_of_another_municipality_and_unknown_damage_cause(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-request-slip-create']);
        $otherBarangay = Barangay::factory()->create();

        $this->post(route('change-meter-request-slip.store'), $this->validSlipInput(['barangay_id' => $otherBarangay->id, 'damage_cause' => 'NOT A CAUSE']))
            ->assertSessionHasErrors(['barangay_id', 'damage_cause']);
    }

    /**
     * @dataProvider accountBlockingCases
     */
    public function test_account_number_rule(string $existingRecord, bool $isBlocked, string $expectedMessagePart): void
    {
        $this->actingAsUserWithPermissions(['change-meter-request-slip-create']);
        $accountNumber = '1234567890';

        match ($existingRecord) {
            'pending slip' => $this->createSlip(),
            'rejected slip' => $this->createSlip(['status' => ChangeMeterRequestSlip::STATUS_REJECTED]),
            'pending request' => $this->createChangeMeterRequest($accountNumber, null),
            'dispatched request' => $this->createChangeMeterRequest($accountNumber, ChangeMeterRequest::STATUS_DISPATCHED),
            'acted completed request' => $this->createChangeMeterRequest($accountNumber, ChangeMeterRequest::STATUS_ACTED_COMPLETED),
            'acted not completed request' => $this->createChangeMeterRequest($accountNumber, ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED),
            'accepted slip with acted request' => $this->createSlip([
                'status' => ChangeMeterRequestSlip::STATUS_ACCEPTED,
                'change_meter_request_id' => $this->createChangeMeterRequest($accountNumber, ChangeMeterRequest::STATUS_ACTED_COMPLETED),
            ]),
            'accepted slip with dispatched request' => $this->createSlip([
                'status' => ChangeMeterRequestSlip::STATUS_ACCEPTED,
                'change_meter_request_id' => $this->createChangeMeterRequest($accountNumber, ChangeMeterRequest::STATUS_DISPATCHED),
            ]),
        };

        $checkResponse = $this->getJson(route('change-meter-request-slip.check-account', ['account_number' => $accountNumber]))->assertOk();
        $this->assertSame($isBlocked, $checkResponse->json('exists'));

        $storeResponse = $this->post(route('change-meter-request-slip.store'), $this->validSlipInput());

        if ($isBlocked) {
            $storeResponse->assertSessionHasErrors('account_number');
            $this->assertStringContainsString($expectedMessagePart, session('errors')->first('account_number'));
        } else {
            $storeResponse->assertSessionHasNoErrors();
        }
    }

    public static function accountBlockingCases(): array
    {
        return [
            'pending slip blocks' => ['pending slip', true, 'pending change meter request slip'],
            'pending change meter request blocks' => ['pending request', true, 'pending change meter request'],
            'dispatched change meter request blocks' => ['dispatched request', true, 'dispatched change meter request'],
            'accepted slip whose request is dispatched blocks' => ['accepted slip with dispatched request', true, 'dispatched change meter request'],
            'rejected slip allows' => ['rejected slip', false, ''],
            'acted completed request allows' => ['acted completed request', false, ''],
            'acted not completed request allows' => ['acted not completed request', false, ''],
            'accepted slip whose request is acted allows' => ['accepted slip with acted request', false, ''],
        ];
    }

    public function test_update_changes_a_pending_slip_but_not_an_accepted_one(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-request-slip-edit']);
        $pendingSlip = $this->createSlip();
        $acceptedSlip = $this->createSlip(['account_number' => '555', 'status' => ChangeMeterRequestSlip::STATUS_ACCEPTED]);

        $this->put(route('change-meter-request-slip.update', $pendingSlip), $this->validSlipInput(['first_name' => 'PEDRO']))
            ->assertSessionHasNoErrors();
        $this->assertSame('PEDRO', $pendingSlip->fresh()->first_name);

        $this->put(route('change-meter-request-slip.update', $acceptedSlip), $this->validSlipInput(['first_name' => 'PEDRO']))
            ->assertSessionHas('error');
        $this->assertSame('JUAN', $acceptedSlip->fresh()->first_name);
        $this->get(route('change-meter-request-slip.edit', $acceptedSlip))->assertRedirect(route('change-meter-request-slip.index'));
    }

    public function test_reject_needs_edit_permission_a_reason_and_a_pending_slip(): void
    {
        $slip = $this->createSlip();

        $this->actingAsUserWithPermissions(['change-meter-request-slip-list']);
        $this->post(route('change-meter-request-slip.reject'), ['request_slip_id' => $slip->id, 'rejection_reason' => 'Wrong account'])->assertForbidden();

        $rejectingUser = $this->actingAsUserWithPermissions(['change-meter-request-slip-edit']);
        $this->post(route('change-meter-request-slip.reject'), ['request_slip_id' => $slip->id])->assertSessionHasErrors('rejection_reason');
        $this->post(route('change-meter-request-slip.reject'), ['request_slip_id' => 999999, 'rejection_reason' => 'x'])->assertNotFound();

        $this->post(route('change-meter-request-slip.reject'), ['request_slip_id' => $slip->id, 'rejection_reason' => 'Wrong account'])
            ->assertRedirect(route('change-meter-request-slip.index'));
        $slip->refresh();
        $this->assertSame(ChangeMeterRequestSlip::STATUS_REJECTED, $slip->status);
        $this->assertSame('Wrong account', $slip->rejection_remarks);
        $this->assertSame($rejectingUser->id, (int) $slip->rejected_by);

        $this->post(route('change-meter-request-slip.reject'), ['request_slip_id' => $slip->id, 'rejection_reason' => 'Again'])->assertSessionHas('error');
        $this->assertSame('Wrong account', $slip->fresh()->rejection_remarks);
    }

    public function test_destroy_deletes_only_pending_slips(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-request-slip-delete']);
        $pendingSlip = $this->createSlip();
        $rejectedSlip = $this->createSlip(['account_number' => '555', 'status' => ChangeMeterRequestSlip::STATUS_REJECTED]);

        $this->delete(route('change-meter-request-slip.destroy', $pendingSlip))->assertSessionHas('success');
        $this->delete(route('change-meter-request-slip.destroy', $rejectedSlip))->assertSessionHas('error');

        $this->assertSoftDeleted($pendingSlip);
        $this->assertNotSoftDeleted($rejectedSlip);
    }

    public function test_details_need_login_and_hide_the_rejecting_users_account(): void
    {
        $rejectingUser = User::factory()->create(['email' => 'rejecter@example.test']);
        $slip = $this->createSlip(['status' => ChangeMeterRequestSlip::STATUS_REJECTED]);
        $slip->forceFill(['rejected_by' => $rejectingUser->id])->save();

        $this->getJson(route('change-meter-request-slip.details', $slip))->assertUnauthorized();
        $this->getJson('/api/slips/'.$slip->id)->assertNotFound();

        $this->actingAsUserWithPermissions(['change-meter-request-slip-list']);
        $response = $this->getJson(route('change-meter-request-slip.details', $slip))
            ->assertOk()
            ->assertJsonPath('slip.control_no', $slip->control_no)
            ->assertJsonPath('slip.municipality.municipality_name', $this->municipality->municipality_name)
            ->assertJsonPath('slip.rejected_by.name', $rejectingUser->name);

        $this->assertStringNotContainsString('rejecter@example.test', $response->getContent());
    }

    public function test_report_pdf_includes_the_whole_last_day(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-request-slip-list']);
        $lateOnLastDaySlip = $this->createSlip();
        $lateOnLastDaySlip->forceFill(['created_at' => '2026-12-10 18:30:00'])->save();

        $this->get(route('generateChangeMeterRequestSlipReport', ['date_from' => '2026-12-01', 'date_to' => '2026-12-10']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertSame([$lateOnLastDaySlip->id], view()->shared('datas')->pluck('id')->all());

        $this->get(route('generateChangeMeterRequestSlipReport', ['date_from' => '2026-12-11', 'date_to' => '2026-12-12']))->assertOk();
        $this->assertSame([], view()->shared('datas')->pluck('id')->all());

        $this->get(route('change-meter-request-slip.viewReport'))->assertOk()->assertSee('BURNED METER');
    }
}
