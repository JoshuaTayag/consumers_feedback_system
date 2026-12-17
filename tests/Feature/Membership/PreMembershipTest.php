<?php

namespace Tests\Feature\Membership;

use App\Http\Requests\Membership\PreMembershipRequest;
use App\Models\DataManagement\Barangay;
use App\Models\Premembership;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class PreMembershipTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    private function validFormData(Barangay $barangay, array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'membership_kind' => PreMembershipRequest::KIND_SINGLE,
            'spouse' => 'Dropped for single',
            'date_of_birth' => '1990-04-12',
            'contact_no' => '09181234567',
            'district' => $barangay->municipality->district_id,
            'municipality' => $barangay->municipality_id,
            'barangay' => $barangay->id,
            'place_conducted' => config('membership.pms_places')[0],
            'date_conducted' => '2026-12-01',
            'time_conducted' => '10:00',
            'pms_conductor' => config('membership.pms_conductors')[0],
        ], $overrides);
    }

    private function createPreMember(Barangay $barangay, array $attributes = []): Premembership
    {
        return Premembership::create($attributes + [
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'joint' => false,
            'single' => true,
            'date_of_birth' => '1985-01-01',
            'district_id' => $barangay->municipality->district_id,
            'municipality_id' => $barangay->municipality_id,
            'barangay_id' => $barangay->id,
            'date_and_time_conducted' => '2026-11-05 14:00:00',
            'pms_conductor' => config('membership.pms_conductors')[1],
            'place_conducted' => config('membership.pms_places')[1],
        ]);
    }

    public function test_guest_and_users_without_permission_are_blocked(): void
    {
        $this->get(route('pre_membership_index'))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions();
        $this->get(route('pre_membership_index'))->assertForbidden();
        $this->get(route('pre_membership_create'))->assertForbidden();
    }

    public function test_store_saves_the_attendee_in_the_main_database(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-create']);
        $barangay = Barangay::factory()->create();

        $this->get(route('pre_membership_create'))->assertOk();
        $this->post(route('preMembershipStore'), $this->validFormData($barangay))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pre_membership_index'));

        $preMember = Premembership::firstOrFail();
        $this->assertSame($barangay->id, (int) $preMember->barangay_id);
        $this->assertSame('1990-04-12', $preMember->date_of_birth->format('Y-m-d'));
        $this->assertSame('2026-12-01 10:00', $preMember->date_and_time_conducted->format('Y-m-d H:i'));
        $this->assertTrue($preMember->single);
        $this->assertFalse($preMember->joint);
        $this->assertNull($preMember->spouse);
    }

    public function test_joint_needs_a_spouse_and_juridical_is_saved(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-create']);
        $barangay = Barangay::factory()->create();

        $this->post(route('preMembershipStore'), $this->validFormData($barangay, ['membership_kind' => PreMembershipRequest::KIND_JOINT, 'spouse' => '']))
            ->assertSessionHasErrors('spouse');
        $this->post(route('preMembershipStore'), $this->validFormData($barangay, ['membership_kind' => PreMembershipRequest::KIND_JOINT, 'spouse' => 'Maria']))
            ->assertSessionHasNoErrors();
        $this->post(route('preMembershipStore'), $this->validFormData($barangay, ['first_name' => 'Corp', 'membership_kind' => PreMembershipRequest::KIND_JURIDICAL]))
            ->assertSessionHasNoErrors();

        $jointMember = Premembership::where('first_name', 'Juan')->firstOrFail();
        $this->assertTrue($jointMember->joint);
        $this->assertFalse($jointMember->single);
        $this->assertSame('Maria', $jointMember->spouse);
        $this->assertTrue(Premembership::where('first_name', 'Corp')->firstOrFail()->juridical);
    }

    public function test_date_of_birth_is_required_and_the_lists_are_checked(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-create']);
        $barangay = Barangay::factory()->create();

        $this->post(route('preMembershipStore'), $this->validFormData($barangay, [
            'date_of_birth' => '',
            'contact_no' => '12345',
            'place_conducted' => 'Somewhere else',
            'time_conducted' => '09:00',
            'pms_conductor' => 'Unknown person',
            'municipality' => 999,
        ]))->assertSessionHasErrors(['date_of_birth', 'contact_no', 'place_conducted', 'time_conducted', 'pms_conductor', 'municipality']);

        $this->assertDatabaseCount('pre_membership', 0);
    }

    public function test_same_name_is_blocked_only_with_the_same_date_of_birth(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-create']);
        $barangay = Barangay::factory()->create();
        $this->post(route('preMembershipStore'), $this->validFormData($barangay));

        $this->post(route('preMembershipStore'), $this->validFormData($barangay))->assertSessionHasErrors('first_name');
        $this->post(route('preMembershipStore'), $this->validFormData($barangay, ['date_of_birth' => '1991-04-12']))->assertSessionHasNoErrors();
        $this->assertSame(2, Premembership::count());

        Premembership::whereDate('date_of_birth', '1990-04-12')->firstOrFail()->delete();
        $this->post(route('preMembershipStore'), $this->validFormData($barangay))->assertSessionHasNoErrors();
    }

    public function test_update_keeps_old_values_that_are_no_longer_listed(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-edit']);
        $barangay = Barangay::factory()->create();
        $preMember = $this->createPreMember($barangay, [
            'pms_conductor' => 'Former Conductor ',
            'place_conducted' => 'Old Barangay Hall',
            'date_and_time_conducted' => '2024-03-01 09:00:00',
        ]);

        $this->get(route('pre_membership_edit', $preMember))->assertOk()
            ->assertSee('<option value="Former Conductor" selected', false)
            ->assertSee('<option value="Old Barangay Hall" selected', false)
            ->assertSee('<option value="09:00" selected', false);

        $this->put(route('preMembershipUpdate', $preMember), $this->validFormData($barangay, [
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'date_of_birth' => '1985-01-01',
            'pms_conductor' => 'Former Conductor',
            'place_conducted' => 'Old Barangay Hall',
            'date_conducted' => '2024-03-01',
            'time_conducted' => '09:00',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('pre_membership_index'));

        $preMember->refresh();
        $this->assertSame('Former Conductor', $preMember->pms_conductor);
        $this->assertSame('2024-03-01 09:00', $preMember->date_and_time_conducted->format('Y-m-d H:i'));
        $this->assertSame('09181234567', $preMember->contact_no);
    }

    public function test_the_old_placeholder_birth_date_must_be_replaced_when_editing(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-edit', 'pre-membership-list']);
        $preMember = $this->createPreMember(Barangay::factory()->create(), ['date_of_birth' => Premembership::PLACEHOLDER_DATE_OF_BIRTH]);

        $this->get(route('pre_membership_edit', $preMember))->assertOk()
            ->assertSee('No real date of birth was saved before')
            ->assertDontSee('value="'.Premembership::PLACEHOLDER_DATE_OF_BIRTH.'"', false);
        $this->get(route('pre_membership_index'))->assertOk()->assertSee('Not recorded');
    }

    public function test_index_searches_and_filters_by_place_and_conductor(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-list']);
        $barangay = Barangay::factory()->create();
        $this->createPreMember($barangay, ['last_name' => 'Placeone', 'place_conducted' => config('membership.pms_places')[0]]);
        $this->createPreMember($barangay, ['last_name' => 'Placetwo', 'pms_conductor' => config('membership.pms_conductors')[2].' ']);

        $this->get(route('pre_membership_index'))->assertOk()->assertSee('Placeone')->assertSee('Placetwo');
        $this->get(route('pre_membership_index', ['search' => 'placetwo']))->assertOk()->assertSee('Placetwo')->assertDontSee('Placeone');
        $this->get(route('pre_membership_index', ['place' => config('membership.pms_places')[0]]))->assertOk()->assertSee('Placeone')->assertDontSee('Placetwo');
        $this->get(route('pre_membership_index', ['conductor' => config('membership.pms_conductors')[2]]))->assertOk()->assertSee('Placetwo')->assertDontSee('Placeone');
    }

    public function test_destroy_soft_deletes_the_attendee(): void
    {
        $this->actingAsUserWithPermissions(['pre-membership-delete']);
        $preMember = $this->createPreMember(Barangay::factory()->create());

        $this->delete(route('preMembershipDestroy', $preMember))->assertRedirect(route('pre_membership_index'));

        $this->assertSoftDeleted($preMember);
    }

    public function test_online_seminar_page_opens_for_logged_in_users(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get(route('online.pms'))->assertOk();
    }
}
