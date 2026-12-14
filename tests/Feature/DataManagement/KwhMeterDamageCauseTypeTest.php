<?php

namespace Tests\Feature\DataManagement;

use App\Models\DataManagement\KwhMeterDamageCauseType;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class KwhMeterDamageCauseTypeTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get(route('kwh-meter-damage-cause-types.index'))->assertForbidden();
    }

    public function test_index_lists_and_filters_damage_cause_types(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-damage-cause-list']);
        KwhMeterDamageCauseType::factory()->create(['name' => 'Burnt']);
        KwhMeterDamageCauseType::factory()->create(['name' => 'Tampered']);

        $this->get(route('kwh-meter-damage-cause-types.index'))->assertOk()->assertSee('Burnt')->assertSee('Tampered');
        $this->get(route('kwh-meter-damage-cause-types.index', ['name' => 'Tamp']))->assertOk()->assertDontSee('Burnt')->assertSee('Tampered');
    }

    public function test_store_creates_a_damage_cause_type(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-damage-cause-create']);

        $this->post(route('kwh-meter-damage-cause-types.store'), [
            'name' => 'Burnt',
            'description' => 'Meter burnt by overload',
        ])->assertRedirect(route('kwh-meter-damage-cause-types.index'));

        $this->assertDatabaseHas('kwh_meter_damage_cause_types', ['name' => 'Burnt']);
    }

    public function test_store_rejects_a_duplicate_name_and_missing_description(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-damage-cause-create']);
        KwhMeterDamageCauseType::factory()->create(['name' => 'Burnt']);

        $this->post(route('kwh-meter-damage-cause-types.store'), ['name' => 'Burnt'])
            ->assertSessionHasErrors(['name', 'description']);
    }

    public function test_update_allows_keeping_the_same_name(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-damage-cause-edit']);
        $damageCauseType = KwhMeterDamageCauseType::factory()->create(['name' => 'Burnt']);

        $this->put(route('kwh-meter-damage-cause-types.update', $damageCauseType), [
            'name' => 'Burnt',
            'description' => 'Updated description',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Updated description', $damageCauseType->fresh()->description);
    }

    public function test_destroy_soft_deletes_an_unreferenced_damage_cause_type(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-damage-cause-delete']);
        $damageCauseType = KwhMeterDamageCauseType::factory()->create();

        $this->delete(route('kwh-meter-damage-cause-types.destroy', $damageCauseType))->assertSessionHas('success');

        $this->assertSoftDeleted($damageCauseType);
    }

    public function test_destroy_is_blocked_while_a_change_meter_request_uses_it(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-damage-cause-delete']);
        $damageCauseType = KwhMeterDamageCauseType::factory()->create();
        $this->insertPlaceholderRow('change_meter_requests', ['damage_cause' => $damageCauseType->id]);

        $this->delete(route('kwh-meter-damage-cause-types.destroy', $damageCauseType))
            ->assertSessionHas('error', 'This damage cause type cannot be deleted because it is referenced by: Change Meter Request.');

        $this->assertNotSoftDeleted($damageCauseType);
    }
}
