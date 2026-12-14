<?php

namespace Tests\Feature\ChangeMeter;

use App\Models\ChangeMeterLeadContractor;
use App\Models\ChangeMeterRequestContractor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class ChangeMeterContractorTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    private function createContractor(array $attributes = []): ChangeMeterRequestContractor
    {
        return ChangeMeterRequestContractor::create($attributes + [
            'first_name' => 'JUAN',
            'last_name' => 'CRUZ',
            'address' => 'TACLOBAN',
            'status' => 1,
        ]);
    }

    private function validContractorInput(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'JUAN',
            'last_name' => 'CRUZ',
            'address' => 'TACLOBAN',
            'mobile_number' => '09171234567',
            'status' => 1,
        ];
    }

    public function test_contractor_pages_need_permission(): void
    {
        $this->get(route('change-meter-contractor.index'))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions();
        $this->get(route('change-meter-contractor.index'))->assertForbidden();
        $this->get(route('change-meter-lead-contractor.index'))->assertForbidden();
    }

    public function test_index_lists_contractors_and_team_leads(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-contractor-list']);
        $teamLead = ChangeMeterLeadContractor::create(['contractor_team_leader_full_name' => 'LEAD ONE', 'area' => 'A1', 'municipality' => 'TOWN']);
        $this->createContractor(['last_name' => 'LISTED', 'team_leader_id' => $teamLead->id]);

        $this->get(route('change-meter-contractor.index'))->assertOk()->assertSee('LISTED')->assertSee('LEAD ONE')->assertDontSee('Create New Record');
        $this->get(route('change-meter-lead-contractor.index'))->assertOk()->assertSeeInOrder(['LEAD ONE', '<td>1</td>'], false);
    }

    public function test_store_saves_only_validated_fields(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-contractor-create']);
        $login = User::factory()->create();

        $this->post(route('change-meter-contractor.store'), $this->validContractorInput(['user_id' => $login->id, 'id' => 999, 'deleted_at' => now()]))
            ->assertRedirect(route('change-meter-contractor.index'))
            ->assertSessionHasNoErrors();

        $contractor = ChangeMeterRequestContractor::sole();
        $this->assertNotSame(999, $contractor->id);
        $this->assertNull($contractor->deleted_at);
        $this->assertSame($login->id, (int) $contractor->user_id);
    }

    public function test_a_login_can_belong_to_only_one_contractor(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-contractor-create', 'change-meter-contractor-edit']);
        $login = User::factory()->create();
        $contractor = $this->createContractor(['user_id' => $login->id]);

        $this->post(route('change-meter-contractor.store'), $this->validContractorInput(['user_id' => $login->id]))
            ->assertSessionHasErrors(['user_id' => 'This login is already linked to another contractor.']);

        $this->put(route('change-meter-contractor.update', $contractor), $this->validContractorInput(['user_id' => $login->id, 'first_name' => 'PEDRO']))
            ->assertSessionHasNoErrors();
        $this->assertSame('PEDRO', $contractor->fresh()->first_name);
    }

    public function test_store_rejects_an_unknown_status(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-contractor-create']);

        $this->post(route('change-meter-contractor.store'), $this->validContractorInput(['status' => 7]))->assertSessionHasErrors('status');
    }

    public function test_contractor_used_as_crew_cannot_be_deleted(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-contractor-delete']);
        $crewContractor = $this->createContractor();
        $unusedContractor = $this->createContractor(['last_name' => 'UNUSED']);
        $this->insertPlaceholderRow('change_meter_requests', ['crew' => $crewContractor->id]);

        $this->delete(route('change-meter-contractor.destroy', $crewContractor))
            ->assertSessionHas('error', 'This contractor cannot be deleted because it is referenced by: Change Meter Request.');
        $this->delete(route('change-meter-contractor.destroy', $unusedContractor))->assertSessionHas('success');

        $this->assertNotSoftDeleted($crewContractor);
        $this->assertSoftDeleted($unusedContractor);
    }

    public function test_team_lead_signature_is_stored_replaced_and_removed(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-contractor-create', 'change-meter-contractor-edit', 'change-meter-contractor-delete']);

        $this->post(route('change-meter-lead-contractor.store'), [
            'contractor_team_leader_full_name' => 'LEAD ONE',
            'area' => 'A1',
            'municipality' => 'TOWN',
            'signature' => UploadedFile::fake()->image('signature.png', 800, 300),
        ])->assertRedirect(route('change-meter-lead-contractor.index'))->assertSessionHasNoErrors();

        $teamLead = ChangeMeterLeadContractor::sole();
        $firstSignaturePath = $teamLead->signature_path;
        $this->assertFileExists(public_path($firstSignaturePath));

        $this->put(route('change-meter-lead-contractor.update', $teamLead), [
            'contractor_team_leader_full_name' => 'LEAD ONE',
            'area' => 'A2',
            'municipality' => 'TOWN',
            'signature' => UploadedFile::fake()->image('new-signature.png', 400, 200),
        ])->assertSessionHasNoErrors();

        $secondSignaturePath = $teamLead->fresh()->signature_path;
        $this->assertNotSame($firstSignaturePath, $secondSignaturePath);
        $this->assertFileDoesNotExist(public_path($firstSignaturePath));
        $this->assertFileExists(public_path($secondSignaturePath));

        $this->delete(route('change-meter-lead-contractor.destroy', $teamLead))->assertSessionHas('success');
        $this->assertFileDoesNotExist(public_path($secondSignaturePath));
    }

    public function test_team_lead_name_stays_unique_and_lead_with_contractors_cannot_be_deleted(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-contractor-edit', 'change-meter-contractor-delete']);
        $teamLead = ChangeMeterLeadContractor::create(['contractor_team_leader_full_name' => 'LEAD ONE', 'area' => 'A1', 'municipality' => 'TOWN']);
        ChangeMeterLeadContractor::create(['contractor_team_leader_full_name' => 'LEAD TWO', 'area' => 'A1', 'municipality' => 'TOWN']);
        $this->createContractor(['team_leader_id' => $teamLead->id]);

        $this->put(route('change-meter-lead-contractor.update', $teamLead), ['contractor_team_leader_full_name' => 'LEAD TWO', 'area' => 'A1', 'municipality' => 'TOWN'])
            ->assertSessionHasErrors('contractor_team_leader_full_name');
        $this->put(route('change-meter-lead-contractor.update', $teamLead), ['contractor_team_leader_full_name' => 'LEAD ONE', 'area' => 'A9', 'municipality' => 'TOWN'])
            ->assertSessionHasNoErrors();

        $this->delete(route('change-meter-lead-contractor.destroy', $teamLead))
            ->assertSessionHas('error', 'This team lead cannot be deleted because it is referenced by: Contractor.');
        $this->assertNotSoftDeleted($teamLead);
    }
}
