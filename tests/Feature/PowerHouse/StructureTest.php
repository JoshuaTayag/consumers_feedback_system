<?php

namespace Tests\Feature\PowerHouse;

use App\Models\DataManagement\Structure;
use App\Models\DataManagement\StructureItem;
use App\Models\Temporary\TempStructureItem;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class StructureTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    private const PRISM_ITEM_ID = 'aaaaaaaa-0000-0000-0000-000000000001';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::connection('prismWarehouseConnection')->create('item', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('code');
            $table->string('description');
            $table->decimal('price', 12, 4)->default(0);
            $table->integer('total_quantity')->default(0);
            $table->integer('quantity_on_queue')->default(0);
        });

        DB::connection('prismWarehouseConnection')->table('item')->insert([
            ['id' => self::PRISM_ITEM_ID, 'code' => 'ITM-001', 'description' => 'POLE BAND', 'price' => 150.5, 'total_quantity' => 10, 'quantity_on_queue' => 0],
            ['id' => 'aaaaaaaa-0000-0000-0000-000000000002', 'code' => 'ITM-002', 'description' => 'OUT OF STOCK BOLT', 'price' => 5, 'total_quantity' => 1, 'quantity_on_queue' => 1],
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('structure.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden_everywhere(): void
    {
        $this->actingAsUserWithPermissions();
        $structure = Structure::factory()->create();

        $this->get(route('structure.index'))->assertForbidden();
        $this->get(route('structure.create'))->assertForbidden();
        $this->get(route('structure.edit', $structure))->assertForbidden();
        $this->delete(route('structure.destroy', $structure))->assertForbidden();
        $this->post(route('updateStructureItem'), ['item_id' => self::PRISM_ITEM_ID])->assertForbidden();
    }

    public function test_index_lists_structures_with_item_count_and_status(): void
    {
        $this->actingAsUserWithPermissions(['structure-list']);
        $structure = Structure::factory()->create(['structure_code' => 'STR-POLE', 'status' => Structure::STATUS_INACTIVE]);
        StructureItem::create(['structure_id' => $structure->id, 'item_id' => self::PRISM_ITEM_ID, 'unit_cost' => 1, 'quantity' => 2]);

        $this->get(route('structure.index'))
            ->assertOk()
            ->assertSeeInOrder(['STR-POLE', '<td>1</td>', 'Inactive'], false)
            ->assertDontSee('Create New Structure');
    }

    public function test_create_flow_saves_the_draft_items_with_the_new_structure(): void
    {
        $user = $this->actingAsUserWithPermissions(['structure-create']);

        $this->post(route('updateStructureItem'), ['item_id' => self::PRISM_ITEM_ID])->assertOk()->assertSee('POLE BAND');
        $this->post(route('updateStructureItem'), ['item_id' => self::PRISM_ITEM_ID])->assertOk();
        $draftItem = TempStructureItem::where('user_id', $user->id)->sole();
        $this->assertSame(2, (int) $draftItem->quantity);
        $this->assertEquals(150.5, $draftItem->unit_cost);

        $this->post(route('structureUpdateCost'), ['pk' => $draftItem->id, 'value' => '99.25'])->assertOk();
        $this->post(route('structureUpdateQuantity'), ['pk' => $draftItem->id, 'value' => 5])->assertOk();

        $this->get(route('structure.create'))->assertOk()->assertSee('POLE BAND');

        $this->post(route('structure.store'), ['structure_code' => 'STR-NEW', 'status' => Structure::STATUS_ACTIVE, 'remarks' => 'Pole assembly'])
            ->assertRedirect(route('structure.index'));

        $structure = Structure::where('structure_code', 'STR-NEW')->sole();
        $savedItem = $structure->structureItems()->sole();
        $this->assertSame(self::PRISM_ITEM_ID, $savedItem->item_id);
        $this->assertSame(5, (int) $savedItem->quantity);
        $this->assertEquals(99.25, $savedItem->unit_cost);
        $this->assertSame(0, TempStructureItem::where('user_id', $user->id)->count());
    }

    public function test_item_values_are_validated(): void
    {
        $user = $this->actingAsUserWithPermissions(['structure-create']);
        $draftItem = TempStructureItem::create(['user_id' => $user->id, 'item_id' => self::PRISM_ITEM_ID, 'unit_cost' => 1, 'quantity' => 1]);

        $this->postJson(route('structureUpdateQuantity'), ['pk' => $draftItem->id, 'value' => 0])->assertUnprocessable();
        $this->postJson(route('structureUpdateQuantity'), ['pk' => $draftItem->id, 'value' => 'abc'])->assertUnprocessable();
        $this->postJson(route('structureUpdateQuantity'), ['pk' => $draftItem->id, 'value' => 1.5])->assertUnprocessable();
        $this->postJson(route('structureUpdateCost'), ['pk' => $draftItem->id, 'value' => -1])->assertUnprocessable();
        $this->postJson(route('updateStructureItem'), ['item_id' => 'missing-item'])->assertNotFound();

        $this->assertSame(1, (int) $draftItem->fresh()->quantity);
    }

    public function test_a_user_cannot_change_another_users_draft_items(): void
    {
        $this->actingAsUserWithPermissions(['structure-create']);
        $otherUser = User::factory()->create();
        $otherUsersDraftItem = TempStructureItem::create(['user_id' => $otherUser->id, 'item_id' => self::PRISM_ITEM_ID, 'unit_cost' => 1, 'quantity' => 1]);

        $this->postJson(route('structureUpdateQuantity'), ['pk' => $otherUsersDraftItem->id, 'value' => 9])->assertNotFound();
        $this->deleteJson(route('structureDeleteItem'), ['item_id' => $otherUsersDraftItem->id])->assertNotFound();

        $this->assertSame(1, (int) $otherUsersDraftItem->fresh()->quantity);
    }

    public function test_edit_changes_only_items_of_the_structure_being_edited(): void
    {
        $this->actingAsUserWithPermissions(['structure-edit']);
        $editedStructure = Structure::factory()->create();
        $otherStructure = Structure::factory()->create();
        $editedItem = StructureItem::create(['structure_id' => $editedStructure->id, 'item_id' => self::PRISM_ITEM_ID, 'unit_cost' => 1, 'quantity' => 1]);
        $otherItem = StructureItem::create(['structure_id' => $otherStructure->id, 'item_id' => self::PRISM_ITEM_ID, 'unit_cost' => 1, 'quantity' => 1]);

        $this->post(route('structureUpdateQuantity'), ['pk' => $editedItem->id, 'value' => 4, 'structure_id' => $editedStructure->id])->assertOk();
        $this->postJson(route('structureUpdateQuantity'), ['pk' => $otherItem->id, 'value' => 4, 'structure_id' => $editedStructure->id])->assertNotFound();
        $this->deleteJson(route('structureDeleteItem'), ['item_id' => $otherItem->id, 'structure_id' => $editedStructure->id])->assertNotFound();

        $this->assertSame(4, (int) $editedItem->fresh()->quantity);
        $this->assertSame(1, (int) $otherItem->fresh()->quantity);
    }

    public function test_rows_redrawn_on_the_edit_page_keep_saving_to_that_structure(): void
    {
        $this->actingAsUserWithPermissions(['structure-edit']);
        $structure = Structure::factory()->create();

        $this->post(route('updateStructureItem'), ['item_id' => self::PRISM_ITEM_ID, 'structure_id' => $structure->id])
            ->assertOk()
            ->assertSee('POLE BAND');

        $this->assertSame(1, $structure->structureItems()->count());
        $this->assertSame(0, TempStructureItem::count());

        $this->get(route('structure.edit', $structure))->assertOk()->assertSee('const structureId = '.$structure->id, false);
    }

    public function test_draft_changes_need_create_and_structure_changes_need_edit_permission(): void
    {
        $this->actingAsUserWithPermissions(['structure-edit']);
        $this->post(route('updateStructureItem'), ['item_id' => self::PRISM_ITEM_ID])->assertForbidden();

        $this->actingAsUserWithPermissions(['structure-create']);
        $structure = Structure::factory()->create();
        $this->post(route('updateStructureItem'), ['item_id' => self::PRISM_ITEM_ID, 'structure_id' => $structure->id])->assertForbidden();
    }

    public function test_update_changes_details_and_allows_keeping_the_same_code(): void
    {
        $this->actingAsUserWithPermissions(['structure-edit']);
        $structure = Structure::factory()->create(['structure_code' => 'STR-1']);
        Structure::factory()->create(['structure_code' => 'STR-TAKEN']);

        $this->put(route('structure.update', $structure), ['structure_code' => 'STR-1', 'status' => Structure::STATUS_INACTIVE, 'remarks' => 'Updated'])
            ->assertRedirect(route('structure.index'))
            ->assertSessionHasNoErrors();
        $this->assertSame(Structure::STATUS_INACTIVE, $structure->fresh()->status);

        $this->put(route('structure.update', $structure), ['structure_code' => 'STR-TAKEN', 'status' => 5])
            ->assertSessionHasErrors(['structure_code', 'status']);
    }

    public function test_destroy_deletes_the_structure_and_its_items(): void
    {
        $this->actingAsUserWithPermissions(['structure-delete']);
        $structure = Structure::factory()->create();
        StructureItem::create(['structure_id' => $structure->id, 'item_id' => self::PRISM_ITEM_ID, 'unit_cost' => 1, 'quantity' => 1]);

        $this->delete(route('structure.destroy', $structure))->assertRedirect(route('structure.index'));

        $this->assertModelMissing($structure);
        $this->assertSame(0, StructureItem::count());
    }

    public function test_prism_item_search_is_available_to_any_logged_in_user(): void
    {
        $this->actingAsUserWithPermissions();

        $this->getJson(route('fetchItems'))->assertOk()->assertJsonPath('data.0.code', 'ITM-001')->assertJsonCount(1, 'data');
        $this->getJson(route('fetchItems', ['search' => 'POLE']))->assertOk()->assertJsonPath('data.0.description', 'POLE BAND');
    }
}
