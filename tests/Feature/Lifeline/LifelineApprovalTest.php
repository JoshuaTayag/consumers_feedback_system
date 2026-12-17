<?php

namespace Tests\Feature\Lifeline;

use App\Models\Lifeline;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesLifelineRecords;
use Tests\DatabaseTestCase;

class LifelineApprovalTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesLifelineRecords;

    protected function setUp(): void
    {
        parent::setUp();

        config(['lifeline.window_start_day' => 7, 'lifeline.window_end_day' => 10]);
        $this->travelTo(now()->setDate(2026, 12, 8)->setTime(9, 0));
        $this->createBillingConsumersTable();
    }

    public function test_only_users_with_lifeline_approve_can_approve_or_untag(): void
    {
        $lifeline = $this->createLifeline();
        $this->actingAsUserWithPermissions(['lifeline-list', 'lifeline-create', 'lifeline-edit', 'lifeline-delete']);

        $this->post(route('lifeline.approve', $lifeline))->assertForbidden();
        $this->post(route('uploadLifeline'))->assertForbidden();
        $this->post(route('lifeline.approve.selected'), ['lifeline_ids' => [$lifeline->id]])->assertForbidden();
        $this->post(route('lifeline.untag', $lifeline))->assertForbidden();
        $this->get(route('uploadLifeline'))->assertStatus(405);
    }

    public function test_approve_flags_the_account_in_billing(): void
    {
        $approver = $this->actingAsUserWithPermissions(['lifeline-approve']);
        $this->createBillingAccount('0101-0001');
        $lifeline = $this->createLifeline(['account_no' => '0101-0001', 'date_of_application' => '2026-11-20']);

        $this->from(route('lifeline.index'))->post(route('lifeline.approve', $lifeline))
            ->assertRedirect(route('lifeline.index'))->assertSessionHas('success');

        $lifeline->refresh();
        $this->assertSame(Lifeline::STATUS_APPROVED, $lifeline->application_status);
        $this->assertSame($approver->id, (int) $lifeline->approved_by);
        $this->assertNotNull($lifeline->approved_date);
        $billingAccount = $this->billingAccount('0101-0001');
        $this->assertSame('Yes', $billingAccount->LFflag);
        $this->assertSame('2026-11-20', substr($billingAccount->LFdate, 0, 10));
        $this->assertSame('4Ps', $billingAccount->LFTag);
    }

    public function test_approve_tags_non_4ps_accounts(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-approve']);
        $this->createBillingAccount('0101-0001');
        $lifeline = $this->createLifeline(['account_no' => '0101-0001', 'pppp_id' => null, 'swdo_certificate_no' => 'S-1']);

        $this->post(route('lifeline.approve', $lifeline))->assertSessionHas('success');

        $this->assertSame('Non-4Ps', $this->billingAccount('0101-0001')->LFTag);
    }

    public function test_approve_keeps_the_application_pending_when_billing_has_no_such_account(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-approve']);
        $lifeline = $this->createLifeline(['account_no' => 'MISSING']);

        $this->post(route('lifeline.approve', $lifeline))->assertSessionHas('error');

        $this->assertSame(Lifeline::STATUS_PENDING, $lifeline->fresh()->application_status);
        $this->assertNull($lifeline->fresh()->approved_by);
    }

    public function test_approvals_and_untagging_are_blocked_outside_the_day_window(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-approve', 'lifeline-list']);
        $this->createBillingAccount('0101-0001');
        $this->createBillingAccount('0202-0002', ['LFflag' => 'Yes', 'LFTag' => '4Ps']);
        $pendingLifeline = $this->createLifeline(['account_no' => '0101-0001']);
        $approvedLifeline = $this->createLifeline(['account_no' => '0202-0002', 'application_status' => Lifeline::STATUS_APPROVED]);
        $this->travelTo(now()->setDate(2026, 12, 11));

        $this->post(route('lifeline.approve', $pendingLifeline))->assertSessionHas('error', 'Lifeline approvals and un-tagging are only allowed on days 7 to 10 of the month.');
        $this->post(route('uploadLifeline'))->assertSessionHas('error');
        $this->post(route('lifeline.approve.selected'), ['lifeline_ids' => [$pendingLifeline->id]])->assertSessionHas('error');
        $this->post(route('lifeline.untag', $approvedLifeline))->assertSessionHas('error');

        $this->assertSame(Lifeline::STATUS_PENDING, $pendingLifeline->fresh()->application_status);
        $this->assertSame(Lifeline::STATUS_APPROVED, $approvedLifeline->fresh()->application_status);
        $this->assertSame('No ', $this->billingAccount('0101-0001')->LFflag);
        $this->get(route('lifeline.index'))->assertOk()->assertSee('only allowed on days 7 to 10 of the month');
    }

    public function test_upload_approves_every_pending_application_and_lists_the_skipped_ones(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-approve']);
        $this->createBillingAccount('0101-0001');
        $this->createBillingAccount('0202-0002');
        $firstLifeline = $this->createLifeline(['account_no' => '0101-0001']);
        $secondLifeline = $this->createLifeline(['account_no' => '0202-0002']);
        $missingLifeline = $this->createLifeline(['account_no' => 'MISSING', 'control_no' => '2026-0777']);
        $untaggedLifeline = $this->createLifeline(['account_no' => '0303-0003', 'application_status' => Lifeline::STATUS_UNTAGGED]);

        $this->post(route('uploadLifeline'))
            ->assertSessionHas('warning', '2 lifeline application(s) approved. Not approved because the account was not found in Billing: 2026-0777.');

        $this->assertSame(Lifeline::STATUS_APPROVED, $firstLifeline->fresh()->application_status);
        $this->assertSame(Lifeline::STATUS_APPROVED, $secondLifeline->fresh()->application_status);
        $this->assertSame(Lifeline::STATUS_PENDING, $missingLifeline->fresh()->application_status);
        $this->assertSame(Lifeline::STATUS_UNTAGGED, $untaggedLifeline->fresh()->application_status);
    }

    public function test_approve_selected_only_approves_the_chosen_pending_applications(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-approve']);
        $this->createBillingAccount('0101-0001');
        $this->createBillingAccount('0202-0002');
        $chosenLifeline = $this->createLifeline(['account_no' => '0101-0001']);
        $otherLifeline = $this->createLifeline(['account_no' => '0202-0002']);

        $this->post(route('lifeline.approve.selected'), [])->assertSessionHasErrors('lifeline_ids');
        $this->post(route('lifeline.approve.selected'), ['lifeline_ids' => [$chosenLifeline->id]])
            ->assertSessionHas('success', '1 lifeline application(s) approved.');

        $this->assertSame(Lifeline::STATUS_APPROVED, $chosenLifeline->fresh()->application_status);
        $this->assertSame(Lifeline::STATUS_PENDING, $otherLifeline->fresh()->application_status);
    }

    public function test_untag_clears_the_billing_flag_and_keeps_the_approval_date(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-approve']);
        $this->createBillingAccount('0101-0001', ['LFflag' => 'Yes', 'LFdate' => '2026-11-20', 'LFTag' => '4Ps']);
        $lifeline = $this->createLifeline([
            'account_no' => '0101-0001',
            'application_status' => Lifeline::STATUS_APPROVED,
            'approved_date' => '2026-11-25 10:00:00',
        ]);

        $this->post(route('lifeline.untag', $lifeline), ['account_no' => 'SOMEONE-ELSE'])->assertSessionHas('success');

        $lifeline->refresh();
        $this->assertSame(Lifeline::STATUS_UNTAGGED, $lifeline->application_status);
        $this->assertSame('2026-11-25', $lifeline->approved_date->format('Y-m-d'));
        $this->assertSame('2026-12-08', $lifeline->dis_approved_date->format('Y-m-d'));
        $this->assertSame('2026-12-08', $lifeline->untaggedOn()->format('Y-m-d'));
        $billingAccount = $this->billingAccount('0101-0001');
        $this->assertSame('NO', $billingAccount->LFflag);
        $this->assertNull($billingAccount->LFdate);
        $this->assertNull($billingAccount->LFTag);
    }

    public function test_only_approved_applications_can_be_untagged(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-approve']);
        $this->createBillingAccount('0101-0001');
        $pendingLifeline = $this->createLifeline(['account_no' => '0101-0001']);

        $this->post(route('lifeline.untag', $pendingLifeline))->assertSessionHas('error');
        $this->post(route('lifeline.approve', $this->createLifeline(['account_no' => '0202', 'application_status' => Lifeline::STATUS_APPROVED])))->assertSessionHas('error');

        $this->assertSame(Lifeline::STATUS_PENDING, $pendingLifeline->fresh()->application_status);
    }

    public function test_old_approval_page_opens_the_pending_list(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-list']);

        $this->get(route('approvedLifelineIndex'))->assertRedirect(route('lifeline.index', ['status' => Lifeline::STATUS_PENDING]));
    }

    public function test_pending_list_shows_approve_buttons_only_to_approvers_inside_the_window(): void
    {
        $this->createLifeline();
        $this->actingAsUserWithPermissions(['lifeline-list']);
        $this->get(route('lifeline.index', ['status' => Lifeline::STATUS_PENDING]))->assertOk()
            ->assertDontSee(route('uploadLifeline'))->assertDontSee(route('lifeline.approve.selected'));

        $this->actingAsUserWithPermissions(['lifeline-list', 'lifeline-approve']);
        $this->get(route('lifeline.index', ['status' => Lifeline::STATUS_PENDING]))->assertOk()
            ->assertSee(route('uploadLifeline'))->assertSee(route('lifeline.approve.selected'))->assertSee('Upload (1 pending)');
    }
}
