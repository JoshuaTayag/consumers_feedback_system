<?php

namespace Tests\Feature\DataManagement;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class MunicipalityTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get(route('municipalities.index'))->assertForbidden();
    }

    public function test_index_lists_municipalities_with_their_district(): void
    {
        $this->actingAsUserWithPermissions(['municipality-list']);
        $district = District::factory()->create(['district_name' => 'District I']);
        Municipality::factory()->create(['municipality_name' => 'Palo', 'district_id' => $district->id]);

        $this->get(route('municipalities.index'))->assertOk()->assertSee('Palo')->assertSee('District I');
    }

    public function test_store_creates_a_municipality(): void
    {
        $this->actingAsUserWithPermissions(['municipality-create']);
        $district = District::factory()->create();

        $this->post(route('municipalities.store'), [
            'municipality_name' => 'Palo',
            'district_id' => $district->id,
        ])->assertRedirect(route('municipalities.index'));

        $this->assertDatabaseHas('municipalities', ['municipality_name' => 'Palo']);
    }

    public function test_store_rejects_a_duplicate_name_or_unknown_district(): void
    {
        $this->actingAsUserWithPermissions(['municipality-create']);
        $existingMunicipality = Municipality::factory()->create(['municipality_name' => 'Palo']);

        $this->post(route('municipalities.store'), [
            'municipality_name' => 'Palo',
            'district_id' => $existingMunicipality->district_id,
        ])->assertSessionHasErrors('municipality_name');

        $this->post(route('municipalities.store'), [
            'municipality_name' => 'Tanauan',
            'district_id' => 999,
        ])->assertSessionHasErrors('district_id');
    }

    public function test_update_allows_keeping_the_same_name(): void
    {
        $this->actingAsUserWithPermissions(['municipality-edit']);
        $municipality = Municipality::factory()->create(['municipality_name' => 'Palo']);

        $this->put(route('municipalities.update', $municipality), [
            'municipality_name' => 'Palo',
            'district_id' => $municipality->district_id,
        ])->assertSessionHasNoErrors()->assertRedirect(route('municipalities.index'));
    }

    public function test_destroy_soft_deletes_an_unreferenced_municipality(): void
    {
        $this->actingAsUserWithPermissions(['municipality-delete']);
        $municipality = Municipality::factory()->create();

        $this->delete(route('municipalities.destroy', $municipality))->assertSessionHas('success');

        $this->assertSoftDeleted($municipality);
    }

    public function test_destroy_is_blocked_while_barangays_use_the_municipality(): void
    {
        $this->actingAsUserWithPermissions(['municipality-delete']);
        $municipality = Municipality::factory()->create();
        Barangay::factory()->create(['municipality_id' => $municipality->id]);

        $this->delete(route('municipalities.destroy', $municipality))
            ->assertSessionHas('error', 'This municipality cannot be deleted because it is referenced by: Barangay.');

        $this->assertNotSoftDeleted($municipality);
    }

    public function test_destroy_checks_tables_that_live_in_the_main_database(): void
    {
        $this->actingAsUserWithPermissions(['municipality-delete']);
        $municipality = Municipality::factory()->create();
        $this->insertPlaceholderRow('lifelines', ['municipality_id' => $municipality->id]);
        $this->insertPlaceholderRow('material_requisition_forms', ['municipality_id' => $municipality->id]);

        $this->delete(route('municipalities.destroy', $municipality))->assertSessionHas(
            'error',
            'This municipality cannot be deleted because it is referenced by: Lifeline, Material Requisition Form.'
        );
    }
}
