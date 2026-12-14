<?php

namespace Tests\Feature\Membership;

use App\Models\DataManagement\Barangay;
use App\Models\Premembership;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class PreMembershipTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    public function test_store_saves_the_pre_member_in_the_main_database(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-create']);
        $barangay = Barangay::factory()->create();

        $this->post(route('preMembershipStore'), $this->validFormData($barangay))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pre_membership_index'));

        $this->assertDatabaseHas('pre_membership', [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'barangay_id' => $barangay->id,
        ]);
    }

    public function test_store_rejects_an_address_that_does_not_exist(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-create']);
        $barangay = Barangay::factory()->create();

        $this->post(route('preMembershipStore'), array_merge($this->validFormData($barangay), [
            'district' => 999,
            'municipality' => 999,
            'barangay' => 999,
        ]))->assertSessionHasErrors(['district', 'municipality', 'barangay']);

        $this->assertDatabaseCount('pre_membership', 0);
    }

    public function test_store_rejects_the_same_first_and_last_name_twice(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-create']);
        $barangay = Barangay::factory()->create();
        $this->post(route('preMembershipStore'), $this->validFormData($barangay));

        $this->post(route('preMembershipStore'), $this->validFormData($barangay))
            ->assertSessionHasErrors('first_name');

        $this->assertSame(1, Premembership::count());
    }

    public function test_update_allows_keeping_the_same_name(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-create', 'pre-membership-edit']);
        $barangay = Barangay::factory()->create();
        $this->post(route('preMembershipStore'), $this->validFormData($barangay));
        $preMember = Premembership::firstOrFail();

        $this->put(route('preMembershipUpdate', $preMember->id), array_merge($this->validFormData($barangay), ['place_conducted' => 'Barangay Hall']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Barangay Hall', $preMember->fresh()->place_conducted);
    }

    private function validFormData(Barangay $barangay): array
    {
        return [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'place_conducted' => 'Main Office',
            'district' => $barangay->municipality->district_id,
            'municipality' => $barangay->municipality_id,
            'barangay' => $barangay->id,
            'date_conducted' => '2026-12-01',
            'time_conducted' => '09:00',
            'pms_conductor' => 'Conductor',
        ];
    }
}
