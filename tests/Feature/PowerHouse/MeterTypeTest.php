<?php

namespace Tests\Feature\PowerHouse;

use App\Models\DataManagement\MeterType;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class MeterTypeTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    private function validMeterTypeInput(array $overrides = []): array
    {
        return $overrides + [
            'meter_brand' => 'BRAND A',
            'meter_code' => 'MC-100',
            'meter_description' => 'Single phase meter',
            'meter_type' => 'Single Phase',
        ];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('meter-type.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get(route('meter-type.index'))->assertForbidden();
    }

    public function test_index_lists_meter_types_and_shows_actions_by_permission(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-type-list']);
        MeterType::factory()->create(['meter_code' => 'MC-LISTED', 'created_at' => null]);

        $this->get(route('meter-type.index'))
            ->assertOk()
            ->assertSee('MC-LISTED')
            ->assertDontSee('Create New Record')
            ->assertDontSee('data-delete-confirmation="Meter Type"', false);
    }

    public function test_index_shows_an_empty_state(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-type-list']);

        $this->get(route('meter-type.index'))->assertOk()->assertSee('No meter types found.');
    }

    public function test_store_creates_a_meter_type(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-type-create']);

        $this->post(route('meter-type.store'), $this->validMeterTypeInput())
            ->assertRedirect(route('meter-type.index'));

        $this->assertDatabaseHas('meter_types', ['meter_code' => 'MC-100', 'meter_brand' => 'BRAND A']);
    }

    public function test_store_rejects_missing_fields_and_a_duplicate_code(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-type-create']);
        MeterType::factory()->create(['meter_code' => 'MC-100']);

        $this->post(route('meter-type.store'), $this->validMeterTypeInput())->assertSessionHasErrors('meter_code');
        $this->post(route('meter-type.store'), [])->assertSessionHasErrors(['meter_brand', 'meter_code', 'meter_description', 'meter_type']);
    }

    public function test_edit_page_shows_the_current_values(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-type-edit']);
        $meterType = MeterType::factory()->create(['meter_code' => 'MC-EDIT']);

        $this->get(route('meter-type.edit', $meterType))->assertOk()->assertSee('value="MC-EDIT"', false);
    }

    public function test_update_allows_keeping_the_same_code(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-type-edit']);
        $meterType = MeterType::factory()->create(['meter_code' => 'MC-100']);

        $this->put(route('meter-type.update', $meterType), $this->validMeterTypeInput(['meter_brand' => 'BRAND B']))
            ->assertRedirect(route('meter-type.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('BRAND B', $meterType->fresh()->meter_brand);
    }

    public function test_destroy_soft_deletes_an_unused_meter_type(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-type-delete']);
        $meterType = MeterType::factory()->create();

        $this->delete(route('meter-type.destroy', $meterType))->assertSessionHas('success');

        $this->assertSoftDeleted($meterType);
    }

    public function test_destroy_is_blocked_while_meters_requests_or_change_meter_requests_use_it(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-type-delete']);
        $meterType = MeterType::factory()->create();
        $this->insertPlaceholderRow('meters', ['meter_type_id' => $meterType->id]);
        $this->insertPlaceholderRow('kwh_meter_requests', ['meter_code_id' => $meterType->id]);
        $this->insertPlaceholderRow('change_meter_requests', ['type_of_meter' => $meterType->id]);

        $this->delete(route('meter-type.destroy', $meterType))
            ->assertSessionHas('error', 'This Meter Type cannot be deleted because it is referenced by: Meter, kWh Meter Request, Change Meter Request.');

        $this->assertNotSoftDeleted($meterType);
    }
}
