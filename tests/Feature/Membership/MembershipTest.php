<?php

namespace Tests\Feature\Membership;

use App\Models\DataManagement\Barangay;
use App\Models\Membership;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesMembershipRecords;
use Tests\DatabaseTestCase;

class MembershipTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesMembershipRecords;

    protected function setUp(): void
    {
        parent::setUp();

        $this->addLegacyMemberColumns();
    }

    private function validPayload(Barangay $barangay, array $overrides = []): array
    {
        return array_merge([
            'or_no' => 'B7654321',
            'or_no_issued' => '2026-12-01',
            'first_name' => 'Pedro',
            'middle_name' => '',
            'last_name' => 'Reyes',
            'joint' => '0',
            'spouse' => 'Should be dropped',
            'date_of_birth' => '1980-05-05',
            'contact_no' => '09171234567',
            'district' => $barangay->municipality->district_id,
            'municipality' => $barangay->municipality_id,
            'barangay' => $barangay->id,
            'sitio' => 'Purok 1',
            'membership_status' => '',
            'membership_type' => 'Residential',
            'remarks' => 'Walk-in',
        ], $overrides);
    }

    public function test_guest_and_users_without_permission_are_blocked(): void
    {
        $this->get(route('membership.index'))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions();
        $this->get(route('membership.index'))->assertForbidden();
        $this->get(route('membership.create'))->assertForbidden();
    }

    public function test_index_searches_and_filters_legacy_members(): void
    {
        $this->actingAsUserWithPermissions(['membership-list']);
        $this->createLegacyMember();
        $this->createLegacyMember(['OR No' => 'C0000001', 'First Name' => 'JOSE', 'Middle Name' => null, 'Last Name' => 'RIZAL', 'Status' => null, 'MemType' => 'Commercial']);

        $this->get(route('membership.index'))->assertOk()->assertSee('MARIA LOPEZ SANTOS')->assertSee('JOSE RIZAL');
        $this->get(route('membership.index', ['search' => 'A1234']))->assertOk()->assertSee('MARIA LOPEZ SANTOS')->assertDontSee('JOSE RIZAL');
        $this->get(route('membership.index', ['search' => 'rizal']))->assertOk()->assertSee('JOSE RIZAL')->assertDontSee('MARIA LOPEZ SANTOS');
        $this->get(route('membership.index', ['type' => 'Commercial']))->assertOk()->assertSee('JOSE RIZAL')->assertDontSee('MARIA LOPEZ SANTOS');
    }

    public function test_store_saves_the_address_as_names_and_keeps_the_leading_zero(): void
    {
        $this->actingAsUserWithPermissions(['membership-create']);
        $barangay = Barangay::factory()->create();

        $this->get(route('membership.create'))->assertOk();
        $this->post(route('membership.store'), $this->validPayload($barangay))->assertSessionHasNoErrors()->assertRedirect(route('membership.index'));

        $member = Membership::where('OR No', 'B7654321')->firstOrFail();
        $this->assertSame('09171234567', $member->text('Celphone'));
        $this->assertSame($barangay->municipality->district->district_name, $member->text('District'));
        $this->assertSame($barangay->municipality->municipality_name, $member->text('Municipality'));
        $this->assertSame($barangay->barangay_name, $member->text('Brgy'));
        $this->assertFalse($member->Joint);
        $this->assertSame('', $member->text('Joint Name'));
        $this->assertSame('', $member->text('Status'));
        $this->assertSame('1980-05-05', $member->DateBirth->format('Y-m-d'));
    }

    public function test_store_enforces_the_legacy_column_sizes_and_unique_or_number(): void
    {
        $this->actingAsUserWithPermissions(['membership-create']);
        $barangay = Barangay::factory()->create();
        $this->createLegacyMember();

        $this->post(route('membership.store'), $this->validPayload($barangay, [
            'or_no' => 'A1234567',
            'first_name' => str_repeat('X', 26),
            'middle_name' => str_repeat('X', 16),
            'remarks' => str_repeat('X', 201),
            'contact_no' => '9171234567',
            'membership_status' => 'Not a status',
            'joint' => '1',
            'spouse' => '',
        ]))->assertSessionHasErrors(['or_no', 'first_name', 'middle_name', 'remarks', 'contact_no', 'membership_status', 'spouse']);

        $this->post(route('membership.store'), $this->validPayload($barangay, ['or_no' => 'B76543210']))->assertSessionHasErrors('or_no');
        $this->assertSame(1, Membership::count());
    }

    public function test_edit_keeps_legacy_values_and_matches_the_saved_address(): void
    {
        $this->actingAsUserWithPermissions(['membership-edit']);
        $barangay = Barangay::factory()->create();
        $member = $this->createLegacyMember([
            'District' => str_pad($barangay->municipality->district->district_name, 20),
            'Municipality' => $barangay->municipality->municipality_name,
            'Brgy' => $barangay->barangay_name,
            'Status' => str_pad('Old Status From Legacy', 30),
        ]);

        $this->get(route('membership.edit', $member))->assertOk()
            ->assertSee('<option value="'.$barangay->id.'" selected', false)
            ->assertSee('<option value="Old Status From Legacy" selected', false);

        $this->put(route('membership.update', $member), $this->validPayload($barangay, [
            'or_no' => 'A1234567',
            'first_name' => 'Maria Edited',
            'membership_status' => 'Old Status From Legacy',
            'joint' => '1',
            'spouse' => 'Jose Santos',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('membership.index'));

        $member->refresh();
        $this->assertSame('Maria Edited', $member->text('First Name'));
        $this->assertSame('Old Status From Legacy', $member->text('Status'));
        $this->assertTrue($member->Joint);
        $this->assertSame('Jose Santos', $member->text('Joint Name'));
    }

    public function test_status_list_uses_the_spellings_of_the_existing_data(): void
    {
        $this->assertContains('Cancelled/Deceased', Membership::statusOptions());
        $this->assertContains('Waive/Transferred', Membership::statusOptions());
    }

    public function test_destroy_soft_deletes_the_member(): void
    {
        $this->actingAsUserWithPermissions(['membership-delete']);
        $member = $this->createLegacyMember();

        $this->delete(route('membership.destroy', $member))->assertRedirect(route('membership.index'));

        $this->assertSoftDeleted($member);
    }

    public function test_the_public_latest_member_api_is_removed(): void
    {
        $this->createLegacyMember();

        $this->getJson('/api/fetch-members')->assertNotFound();
    }
}
