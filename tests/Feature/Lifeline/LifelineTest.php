<?php

namespace Tests\Feature\Lifeline;

use App\Models\DataManagement\Barangay;
use App\Models\Lifeline;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesLifelineRecords;
use Tests\DatabaseTestCase;

class LifelineTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesLifelineRecords;

    private function validPayload(array $overrides = []): array
    {
        $barangay = Barangay::factory()->create();

        return array_merge([
            'applicant_type' => Lifeline::TYPE_FOUR_PS,
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'date_of_birth' => '1985-07-01',
            'marital_status' => config('constants.civil_status')[0]['id'],
            'contact_no' => '09171234567',
            'district' => $barangay->municipality->district_id,
            'municipality' => $barangay->municipality_id,
            'barangay' => $barangay->id,
            'postal_code' => '6500',
            'ownership' => config('constants.ownership')[0]['id'],
            'electric_service_details' => '0202-0002',
            'type_of_id' => config('constants.valid_id')[0]['id'],
            'id_no' => 'PHIL-001',
            'date_of_application' => now()->subDays(2)->format('Y-m-d'),
            'household_id_no' => 'HH-4PS-1',
        ], $overrides);
    }

    private function nonFourPsPayload(array $overrides = []): array
    {
        return $this->validPayload(array_merge([
            'applicant_type' => Lifeline::TYPE_NON_FOUR_PS,
            'household_id_no' => 'ignored for non-4Ps',
            'swdo_certificate_no' => 'SWDO-9',
            'annual_income' => '120,000',
            'validity_period_from' => '2026-01-01',
            'validity_period_to' => '2026-12-31',
        ], $overrides));
    }

    public function test_guest_and_users_without_permission_are_blocked(): void
    {
        $this->get(route('lifeline.index'))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions();
        $this->get(route('lifeline.index'))->assertForbidden();
        $this->get(route('lifeline.create'))->assertForbidden();
        $this->get(route('fetchAccounts'))->assertForbidden();
        $this->get(route('lifeline.report'))->assertForbidden();
    }

    public function test_index_searches_and_filters_by_status_and_type(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-list']);
        $this->createLifeline(['last_name' => 'Pendingson']);
        $this->createLifeline(['last_name' => 'Approvedson', 'application_status' => Lifeline::STATUS_APPROVED, 'account_no' => '0303']);
        $this->createLifeline(['last_name' => 'Nonfourps', 'pppp_id' => null, 'swdo_certificate_no' => 'S-1', 'account_no' => '0404']);

        $this->get(route('lifeline.index'))->assertOk()->assertSee('Pendingson')->assertSee('Approvedson')->assertSee('Nonfourps');
        $this->get(route('lifeline.index', ['search' => 'Approved']))->assertOk()->assertSee('Approvedson')->assertDontSee('Pendingson');
        $this->get(route('lifeline.index', ['search' => '0303']))->assertOk()->assertSee('Approvedson')->assertDontSee('Pendingson');
        $this->get(route('lifeline.index', ['status' => Lifeline::STATUS_PENDING]))->assertOk()->assertSee('Pendingson')->assertDontSee('Approvedson');
        $this->get(route('lifeline.index', ['type' => Lifeline::TYPE_NON_FOUR_PS]))->assertOk()->assertSee('Nonfourps')->assertDontSee('Pendingson');
    }

    public function test_store_saves_a_4ps_application_with_the_next_control_number(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-create']);

        $this->get(route('lifeline.create'))->assertOk();
        $this->post(route('lifeline.store'), $this->validPayload())->assertRedirect(route('lifeline.index'));
        $this->post(route('lifeline.store'), $this->validPayload(['electric_service_details' => '0303-0003', 'id_no' => 'PHIL-002', 'household_id_no' => 'HH-4PS-2']))
            ->assertRedirect(route('lifeline.index'));

        $lifeline = Lifeline::where('account_no', '0202-0002')->firstOrFail();
        $this->assertSame(now()->format('Y').'-0001', $lifeline->control_no);
        $this->assertSame(Lifeline::STATUS_PENDING, $lifeline->application_status);
        $this->assertSame('HH-4PS-1', $lifeline->pppp_id);
        $this->assertNull($lifeline->swdo_certificate_no);
        $this->assertTrue($lifeline->isFourPs());
        $this->assertSame(now()->format('Y').'-0002', Lifeline::where('account_no', '0303-0003')->value('control_no'));
    }

    public function test_store_saves_a_non_4ps_application_without_a_household_id(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-create']);

        $this->post(route('lifeline.store'), $this->nonFourPsPayload())->assertRedirect(route('lifeline.index'));

        $lifeline = Lifeline::firstOrFail();
        $this->assertNull($lifeline->pppp_id);
        $this->assertSame('SWDO-9', $lifeline->swdo_certificate_no);
        $this->assertSame('120,000', $lifeline->annual_income);
        $this->assertSame('2026-12-31', $lifeline->validity_period_to->format('Y-m-d'));
        $this->assertFalse($lifeline->isFourPs());
    }

    public function test_store_validates_each_applicant_type(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-create']);

        $this->post(route('lifeline.store'), $this->validPayload(['household_id_no' => '']))->assertSessionHasErrors('household_id_no');
        $this->post(route('lifeline.store'), $this->nonFourPsPayload(['swdo_certificate_no' => '', 'annual_income' => 'abc', 'validity_period_to' => '2025-01-01']))
            ->assertSessionHasErrors(['swdo_certificate_no', 'annual_income', 'validity_period_to'])
            ->assertSessionDoesntHaveErrors('household_id_no');
        $this->post(route('lifeline.store'), $this->validPayload([
            'contact_no' => '12345',
            'date_of_application' => '2022-12-31',
            'electric_service_details' => '',
            'municipality' => 999,
        ]))->assertSessionHasErrors(['contact_no', 'date_of_application', 'electric_service_details', 'municipality']);

        $this->assertSame(0, Lifeline::count());
    }

    public function test_account_is_blocked_only_while_it_has_a_pending_or_approved_application(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-create']);
        $pendingLifeline = $this->createLifeline(['account_no' => '0202-0002']);

        $this->post(route('lifeline.store'), $this->validPayload())->assertSessionHasErrors('electric_service_details');
        $this->post(route('lifeline.store'), $this->nonFourPsPayload())->assertSessionHasErrors('electric_service_details');

        $pendingLifeline->update(['application_status' => Lifeline::STATUS_UNTAGGED]);
        $this->post(route('lifeline.store'), $this->validPayload())->assertSessionHasNoErrors();
        $this->assertSame(2, Lifeline::where('account_no', '0202-0002')->count());
    }

    public function test_deleted_applications_do_not_block_their_id_numbers(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-create']);
        $this->createLifeline(['account_no' => '0909', 'valid_id_no' => 'PHIL-001', 'pppp_id' => 'HH-4PS-1']);

        $this->post(route('lifeline.store'), $this->validPayload())->assertSessionHasErrors(['id_no', 'household_id_no']);

        Lifeline::where('account_no', '0909')->firstOrFail()->delete();
        $this->post(route('lifeline.store'), $this->validPayload())->assertSessionHasNoErrors();
    }

    public function test_update_keeps_the_control_number_and_account_and_can_switch_type(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-edit']);
        $lifeline = $this->createLifeline(['control_no' => '2026-0042', 'account_no' => '0101-0001']);

        $this->get(route('lifeline.edit', $lifeline))->assertOk()->assertSee('2026-0042');
        $this->put(route('lifeline.update', $lifeline), $this->nonFourPsPayload([
            'first_name' => 'Edited',
            'id_no' => $lifeline->valid_id_no,
            'control_no' => '9999-9999',
            'electric_service_details' => '0505-0005',
        ]))->assertRedirect(route('lifeline.index'));

        $lifeline->refresh();
        $this->assertSame('Edited', $lifeline->first_name);
        $this->assertSame('2026-0042', $lifeline->control_no);
        $this->assertSame('0101-0001', $lifeline->account_no);
        $this->assertNull($lifeline->pppp_id);
        $this->assertSame('SWDO-9', $lifeline->swdo_certificate_no);
        $this->assertSame(Lifeline::STATUS_PENDING, $lifeline->application_status);
    }

    public function test_only_pending_applications_can_be_edited(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-edit']);
        $approvedLifeline = $this->createLifeline(['application_status' => Lifeline::STATUS_APPROVED, 'first_name' => 'Kept']);

        $this->get(route('lifeline.edit', $approvedLifeline))->assertRedirect(route('lifeline.index'))->assertSessionHas('error');
        $this->put(route('lifeline.update', $approvedLifeline), $this->validPayload(['first_name' => 'Changed']))->assertSessionHas('error');

        $this->assertSame('Kept', $approvedLifeline->fresh()->first_name);
        $this->assertSame(Lifeline::STATUS_APPROVED, $approvedLifeline->fresh()->application_status);
    }

    public function test_delete_soft_deletes_pending_and_untagged_but_not_approved(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-delete']);
        $pendingLifeline = $this->createLifeline(['account_no' => '0001']);
        $untaggedLifeline = $this->createLifeline(['account_no' => '0002', 'application_status' => Lifeline::STATUS_UNTAGGED]);
        $approvedLifeline = $this->createLifeline(['account_no' => '0003', 'application_status' => Lifeline::STATUS_APPROVED]);

        $this->delete(route('lifeline.destroy', $pendingLifeline))->assertSessionHas('success');
        $this->delete(route('lifeline.destroy', $untaggedLifeline))->assertSessionHas('success');
        $this->delete(route('lifeline.destroy', $approvedLifeline))->assertSessionHas('error');

        $this->assertSoftDeleted($pendingLifeline);
        $this->assertSoftDeleted($untaggedLifeline);
        $this->assertNotSoftDeleted($approvedLifeline);
    }

    public function test_index_shows_when_each_lifeline_is_valid_until(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17));
        $this->actingAsUserWithPermissions(['lifeline-list']);
        $fourPs = $this->createLifeline(['account_no' => '0001']);
        $expired = $this->nonFourPsLifeline('0002', '2026-12-16');
        $expiringSoon = $this->nonFourPsLifeline('0003', '2027-01-10');
        $valid = $this->nonFourPsLifeline('0004', '2027-06-30');
        $endsToday = $this->nonFourPsLifeline('0005', '2026-12-17');

        $this->assertSame(['label' => 'Until delisted', 'tone' => 'light', 'hint' => null], $fourPs->validity());
        $this->assertSame(['label' => 'Dec 16, 2026', 'tone' => 'danger', 'hint' => 'Expired'], $expired->validity());
        $this->assertSame(['label' => 'Jan 10, 2027', 'tone' => 'warning', 'hint' => 'Expiring soon'], $expiringSoon->validity());
        $this->assertSame(['label' => 'Jun 30, 2027', 'tone' => 'success', 'hint' => null], $valid->validity());
        $this->assertSame('warning', $endsToday->validity()['tone']);
        $expired->update(['application_status' => Lifeline::STATUS_UNTAGGED]);
        $this->assertSame('Un-tagged', $expired->validity()['hint']);

        $this->get(route('lifeline.index'))->assertOk()
            ->assertSee('Valid Until')->assertSee('Until delisted')->assertSee('Jan 10, 2027')->assertSee('Expiring soon');
    }

    public function test_index_filters_expired_and_expiring_soon_non_4ps_lifelines(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 17));
        $this->actingAsUserWithPermissions(['lifeline-list']);
        $this->createLifeline(['account_no' => '0001', 'last_name' => 'Fourps']);
        $this->nonFourPsLifeline('0002', '2026-12-16')->update(['last_name' => 'Expiredson']);
        $this->nonFourPsLifeline('0003', '2026-12-17')->update(['last_name' => 'Todayson']);
        $this->nonFourPsLifeline('0004', '2027-01-16')->update(['last_name' => 'Soonson']);
        $this->nonFourPsLifeline('0005', '2027-01-17')->update(['last_name' => 'Laterson']);
        $this->nonFourPsLifeline('0006', '2026-01-31')->update(['last_name' => 'Untaggedson', 'application_status' => Lifeline::STATUS_UNTAGGED]);

        $this->get(route('lifeline.index', ['validity' => Lifeline::VALIDITY_EXPIRED]))->assertOk()
            ->assertSee('Expiredson')
            ->assertDontSee('Todayson')->assertDontSee('Soonson')->assertDontSee('Laterson')->assertDontSee('Fourps')->assertDontSee('Untaggedson');
        $this->get(route('lifeline.index', ['validity' => Lifeline::VALIDITY_EXPIRING_SOON]))->assertOk()
            ->assertSee('Todayson')->assertSee('Soonson')
            ->assertDontSee('Expiredson')->assertDontSee('Laterson')->assertDontSee('Fourps')->assertDontSee('Untaggedson');
    }

    private function nonFourPsLifeline(string $accountNumber, string $validUntil): Lifeline
    {
        return $this->createLifeline([
            'account_no' => $accountNumber,
            'pppp_id' => null,
            'swdo_certificate_no' => 'S-'.$accountNumber,
            'validity_period_from' => '2026-01-01',
            'validity_period_to' => $validUntil,
            'application_status' => Lifeline::STATUS_APPROVED,
        ]);
    }
}
