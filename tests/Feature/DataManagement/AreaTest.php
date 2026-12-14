<?php

namespace Tests\Feature\DataManagement;

use App\Models\DataManagement\Area;
use App\Models\DataManagement\Feeder;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class AreaTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('areas.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get(route('areas.index'))->assertForbidden();
    }

    public function test_index_lists_and_filters_areas(): void
    {
        $this->actingAsUserWithPermissions(['area-list']);
        Area::factory()->create(['name' => 'AREA 1']);
        Area::factory()->create(['name' => 'AREA 2']);

        $this->get(route('areas.index'))->assertOk()->assertSee('AREA 1')->assertSee('AREA 2');
        $this->get(route('areas.index', ['name' => 'AREA 2']))->assertOk()->assertDontSee('AREA 1')->assertSee('AREA 2');
    }

    public function test_index_shows_an_empty_state_when_there_are_no_areas(): void
    {
        $this->actingAsUserWithPermissions(['area-list']);

        $this->get(route('areas.index'))->assertOk()->assertSee('No areas found.');
    }

    public function test_index_rows_have_delete_confirmation_and_numbering_continues_on_page_two(): void
    {
        $this->actingAsUserWithPermissions(['area-list']);
        Area::factory()->count(16)->sequence(fn ($sequence) => ['name' => sprintf('AREA %02d', $sequence->index + 1)])->create();

        $this->get(route('areas.index'))
            ->assertSee('data-delete-confirmation="Area"', false)
            ->assertSee('data-record-name="AREA 01"', false);

        $this->get(route('areas.index', ['page' => 2]))
            ->assertSee('<td>16</td>', false)
            ->assertSee('AREA 16');
    }

    public function test_store_creates_an_area(): void
    {
        $this->actingAsUserWithPermissions(['area-create']);

        $this->post(route('areas.store'), ['name' => 'AREA 9'])
            ->assertRedirect(route('areas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('areas', ['name' => 'AREA 9']);
    }

    public function test_store_rejects_a_missing_or_duplicate_name(): void
    {
        $this->actingAsUserWithPermissions(['area-create']);
        Area::factory()->create(['name' => 'AREA 1']);

        $this->post(route('areas.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('areas.store'), ['name' => 'AREA 1'])->assertSessionHasErrors('name');
    }

    public function test_update_saves_and_allows_keeping_the_same_name(): void
    {
        $this->actingAsUserWithPermissions(['area-edit']);
        $area = Area::factory()->create(['name' => 'AREA 1']);

        $this->put(route('areas.update', $area), ['name' => 'AREA 1'])->assertSessionHasNoErrors();
        $this->put(route('areas.update', $area), ['name' => 'AREA 5'])->assertRedirect(route('areas.index'));

        $this->assertSame('AREA 5', $area->fresh()->name);
    }

    public function test_destroy_soft_deletes_an_unreferenced_area(): void
    {
        $this->actingAsUserWithPermissions(['area-delete']);
        $area = Area::factory()->create();

        $this->delete(route('areas.destroy', $area))->assertSessionHas('success');

        $this->assertSoftDeleted($area);
    }

    public function test_destroy_is_blocked_while_feeders_use_the_area(): void
    {
        $this->actingAsUserWithPermissions(['area-delete']);
        $area = Area::factory()->create();
        Feeder::factory()->create(['area_id' => $area->id]);

        $this->delete(route('areas.destroy', $area))
            ->assertSessionHas('error', 'This area cannot be deleted because it is referenced by: Feeder.');

        $this->assertNotSoftDeleted($area);
    }

    public function test_api_returns_areas_with_their_feeders(): void
    {
        $area = Area::factory()->create(['name' => 'AREA 1']);
        Feeder::factory()->create(['area_id' => $area->id, 'feeder_name' => '14']);

        $this->getJson('/api/areas')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'AREA 1')
            ->assertJsonPath('data.0.feeders.0.feeder_name', '14');
    }
}
