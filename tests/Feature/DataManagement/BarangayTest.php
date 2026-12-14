<?php

namespace Tests\Feature\DataManagement;

use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\Municipality;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class BarangayTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get(route('barangays.index'))->assertForbidden();
    }

    public function test_index_lists_and_filters_barangays(): void
    {
        $this->actingAsUserWithPermissions(['barangay-list']);
        Barangay::factory()->create(['barangay_name' => 'San Jose']);
        Barangay::factory()->create(['barangay_name' => 'Marasbaras']);

        $this->get(route('barangays.index'))->assertOk()->assertSee('San Jose')->assertSee('Marasbaras');
        $this->get(route('barangays.index', ['barangay' => 'Maras']))->assertOk()->assertDontSee('San Jose')->assertSee('Marasbaras');
    }

    public function test_store_creates_a_barangay(): void
    {
        $this->actingAsUserWithPermissions(['barangay-create']);
        $municipality = Municipality::factory()->create();

        $this->post(route('barangays.store'), [
            'barangay_name' => 'San Jose',
            'municipality_id' => $municipality->id,
        ])->assertRedirect(route('barangays.index'));

        $this->assertDatabaseHas('barangays', ['barangay_name' => 'San Jose', 'municipality_id' => $municipality->id]);
    }

    public function test_store_rejects_an_unknown_or_deleted_municipality(): void
    {
        $this->actingAsUserWithPermissions(['barangay-create']);
        $deletedMunicipality = Municipality::factory()->create();
        $deletedMunicipality->delete();

        $this->post(route('barangays.store'), ['barangay_name' => 'San Jose', 'municipality_id' => 999])
            ->assertSessionHasErrors('municipality_id');
        $this->post(route('barangays.store'), ['barangay_name' => 'San Jose', 'municipality_id' => $deletedMunicipality->id])
            ->assertSessionHasErrors('municipality_id');
    }

    public function test_update_saves_the_barangay(): void
    {
        $this->actingAsUserWithPermissions(['barangay-edit']);
        $barangay = Barangay::factory()->create();

        $this->put(route('barangays.update', $barangay), [
            'barangay_name' => 'Renamed',
            'municipality_id' => $barangay->municipality_id,
        ])->assertRedirect(route('barangays.index'));

        $this->assertSame('Renamed', $barangay->fresh()->barangay_name);
    }

    public function test_destroy_soft_deletes_an_unreferenced_barangay(): void
    {
        $this->actingAsUserWithPermissions(['barangay-delete']);
        $barangay = Barangay::factory()->create();

        $this->delete(route('barangays.destroy', $barangay))->assertSessionHas('success');

        $this->assertSoftDeleted($barangay);
    }

    public function test_destroy_lists_every_module_that_still_uses_the_barangay(): void
    {
        $this->actingAsUserWithPermissions(['barangay-delete']);
        $barangay = Barangay::factory()->create();
        $this->insertPlaceholderRow('pre_membership', [
            'barangay_id' => $barangay->id,
            'municipality_id' => $barangay->municipality_id,
            'district_id' => $barangay->municipality->district_id,
        ]);
        $this->insertPlaceholderRow('change_meter_requests', ['barangay_id' => $barangay->id]);

        $this->delete(route('barangays.destroy', $barangay))->assertSessionHas(
            'error',
            'This barangay cannot be deleted because it is referenced by: Pre-Membership, Change Meter Request.'
        );

        $this->assertNotSoftDeleted($barangay);
    }

    public function test_export_downloads_a_csv_of_all_barangays(): void
    {
        $this->actingAsUserWithPermissions();
        $municipality = Municipality::factory()->create(['municipality_name' => 'Palo']);
        Barangay::factory()->create(['barangay_name' => 'San Jose', 'municipality_id' => $municipality->id]);

        $response = $this->get(route('barangays.exportCsv'));

        $response->assertOk()->assertDownload('barangays.csv');
        $this->assertSame("\"Barangay Name\",\"Municipality Name\"\n\"San Jose\",Palo\n", $response->streamedContent());
    }
}
