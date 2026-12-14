<?php

namespace Tests\Feature\DataManagement;

use App\Models\DataManagement\Area;
use App\Models\DataManagement\Feeder;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class FeederTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get(route('feeders.index'))->assertForbidden();
    }

    public function test_index_lists_and_filters_by_feeder_name(): void
    {
        $this->actingAsUserWithPermissions(['feeder-list']);
        Feeder::factory()->create(['feeder_name' => 'Feeder Alpha']);
        Feeder::factory()->create(['feeder_name' => 'Feeder Bravo']);

        $this->get(route('feeders.index'))->assertOk()->assertSee('Feeder Alpha')->assertSee('Feeder Bravo');
        $this->get(route('feeders.index', ['name' => 'Bravo']))->assertOk()->assertDontSee('Feeder Alpha')->assertSee('Feeder Bravo');
    }

    public function test_index_still_shows_feeders_of_a_deleted_area(): void
    {
        $this->actingAsUserWithPermissions(['feeder-list']);
        $feeder = Feeder::factory()->create(['feeder_name' => 'Orphan Feeder']);
        $feeder->area->delete();

        $this->get(route('feeders.index'))->assertOk()->assertSee('Orphan Feeder');
    }

    public function test_store_creates_a_feeder(): void
    {
        $this->actingAsUserWithPermissions(['feeder-create']);
        $area = Area::factory()->create();

        $this->post(route('feeders.store'), [
            'area_id' => $area->id,
            'feeder_name' => '14',
            'coverage_name' => 'Tacloban North',
        ])->assertRedirect(route('feeders.index'));

        $this->assertDatabaseHas('feeders', ['area_id' => $area->id, 'feeder_name' => '14', 'coverage_name' => 'Tacloban North']);
    }

    public function test_store_validates_the_input(): void
    {
        $this->actingAsUserWithPermissions(['feeder-create']);

        $this->post(route('feeders.store'), ['area_id' => 999])
            ->assertSessionHasErrors(['area_id', 'feeder_name', 'coverage_name']);

        $this->assertDatabaseCount('feeders', 0);
    }

    public function test_store_ignores_fields_that_are_not_validated(): void
    {
        $this->actingAsUserWithPermissions(['feeder-create']);
        $area = Area::factory()->create();

        $this->post(route('feeders.store'), [
            'area_id' => $area->id,
            'feeder_name' => '14',
            'coverage_name' => 'Tacloban North',
            'deleted_at' => now()->toDateTimeString(),
        ]);

        $this->assertNull(Feeder::first()->deleted_at);
    }

    public function test_update_saves_the_feeder(): void
    {
        $this->actingAsUserWithPermissions(['feeder-edit']);
        $feeder = Feeder::factory()->create();

        $this->put(route('feeders.update', $feeder), [
            'area_id' => $feeder->area_id,
            'feeder_name' => '22',
            'coverage_name' => 'Palo',
        ])->assertRedirect(route('feeders.index'));

        $this->assertSame('22', $feeder->fresh()->feeder_name);
    }

    public function test_destroy_soft_deletes_an_unreferenced_feeder(): void
    {
        $this->actingAsUserWithPermissions(['feeder-delete']);
        $feeder = Feeder::factory()->create();

        $this->delete(route('feeders.destroy', $feeder))->assertSessionHas('success');

        $this->assertSoftDeleted($feeder);
    }

    public function test_destroy_is_blocked_while_a_change_meter_request_uses_the_feeder(): void
    {
        $this->actingAsUserWithPermissions(['feeder-delete']);
        $feeder = Feeder::factory()->create();
        $this->insertPlaceholderRow('change_meter_requests', ['feeder_id' => $feeder->id, 'area_id' => $feeder->area_id]);

        $this->delete(route('feeders.destroy', $feeder))
            ->assertSessionHas('error', 'This feeder cannot be deleted because it is referenced by: Change Meter Request.');

        $this->assertNotSoftDeleted($feeder);
    }

    public function test_api_returns_the_feeders_of_an_area(): void
    {
        $area = Area::factory()->create();
        Feeder::factory()->create(['area_id' => $area->id, 'feeder_name' => '14']);
        Feeder::factory()->create(['feeder_name' => 'Other area']);

        $this->getJson('/api/feeders?area_id='.$area->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.feeder_name', '14');

        $this->getJson('/api/feeders')->assertOk()->assertExactJson(['data' => []]);
    }
}
