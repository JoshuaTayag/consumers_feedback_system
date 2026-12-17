<?php

namespace Tests\Feature\Home;

use App\Models\ChangeMeterRequest;
use App\Models\Electrician;
use App\Models\Lifeline;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesChangeMeterRecords;
use Tests\Concerns\CreatesElectricianRecords;
use Tests\Concerns\CreatesLifelineRecords;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class HomePageTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesChangeMeterRecords, CreatesElectricianRecords, CreatesLifelineRecords, InsertsPlaceholderRows;

    public function test_a_user_without_permissions_sees_pending_approvals_and_the_ledger_only(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Needs your action')
            ->assertSee('Pending Approvals')
            ->assertSee(route('ledger.index'))
            ->assertDontSee('Waiting for dispatch')
            ->assertDontSee(route('membership.index'))
            ->assertDontSee(route('lifeline.index'));
    }

    public function test_the_root_url_shows_the_same_home_page(): void
    {
        $this->actingAsUserWithPermissions([]);

        $this->get('/')->assertOk()->assertSee('Needs your action');
    }

    public function test_change_meter_users_see_their_counts(): void
    {
        $this->setUpChangeMeterRecords();
        $this->createChangeMeterRequest(['status' => null]);
        $this->createChangeMeterRequest(['status' => null]);
        $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED]);
        $this->actingAsUserWithPermissions(['change-meter-request-list']);

        $cards = collect($this->get(route('home'))->assertOk()->viewData('dashboardCards'))->keyBy('title');
        $changeMeterCounts = collect($cards['Change Meter']['items'])->pluck('count', 'label');

        $this->assertSame(2, $changeMeterCounts['Waiting for dispatch']);
        $this->assertSame(1, $changeMeterCounts['Dispatched, not yet acted']);
        $this->assertArrayNotHasKey('Slips waiting to be accepted', $changeMeterCounts->all());
        $this->assertArrayNotHasKey('Lifeline', $cards->all());
    }

    public function test_lifeline_users_see_waiting_and_expiring_applications(): void
    {
        $this->createLifeline(['application_status' => Lifeline::STATUS_PENDING]);
        $this->createLifeline(['application_status' => Lifeline::STATUS_APPROVED, 'pppp_id' => null, 'validity_period_to' => now()->addDays(10)->toDateString()]);
        $this->createLifeline(['application_status' => Lifeline::STATUS_APPROVED, 'pppp_id' => null, 'validity_period_to' => now()->addYear()->toDateString()]);
        $this->actingAsUserWithPermissions(['lifeline-list']);

        $cards = collect($this->get(route('home'))->assertOk()->viewData('dashboardCards'))->keyBy('title');
        $lifelineCounts = collect($cards['Lifeline']['items'])->pluck('count');

        $this->assertSame([1, 1], $lifelineCounts->all());
    }

    public function test_electrician_users_see_accreditations_expiring_soon(): void
    {
        $this->createElectrician(['date_of_application' => now()->subDays(340)->toDateString()]);
        $this->createElectrician(['date_of_application' => now()->subDays(20)->toDateString()]);
        $this->createElectrician(['date_of_application' => now()->subDays(400)->toDateString()]);
        $this->actingAsUserWithPermissions(['electrician-list']);

        $cards = collect($this->get(route('home'))->assertOk()->viewData('dashboardCards'))->keyBy('title');

        $this->assertSame(1, $cards['Meters & Electricians']['items'][0]['count']);
        $this->get(route('electrician.index', ['validity' => Electrician::VALIDITY_EXPIRED]))->assertOk();
        $this->assertSame(1, Electrician::withValidity(Electrician::VALIDITY_EXPIRED)->count());
    }

    public function test_shortcut_tiles_follow_permissions(): void
    {
        $this->actingAsUserWithPermissions(['membership-list', 'area-list']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('membership.index'))
            ->assertSee(route('areas.index'))
            ->assertDontSee(route('pre_membership_index'))
            ->assertDontSee(route('feeders.index'));
    }
}
