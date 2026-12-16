<?php

namespace Tests\Feature\Electrician;

use App\Models\DataManagement\Barangay;
use App\Models\Electrician;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesElectricianRecords;
use Tests\DatabaseTestCase;

class ElectricianTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesElectricianRecords;

    private function validPayload(array $overrides = []): array
    {
        $barangay = Barangay::factory()->create();

        return array_merge([
            'first_name' => 'Pedro',
            'last_name' => 'Reyes',
            'sex' => 0,
            'civil_status' => config('constants.civil_status')[0]['id'],
            'date_of_birth' => '1988-05-20',
            'type_of_id' => config('constants.valid_id')[0]['id'],
            'valid_id_no' => 'ID-555',
            'contact_no' => '09181234567',
            'application_type' => 1,
            'application_status' => Electrician::STATUS_APPROVED,
            'date_of_application' => now()->subDays(3)->format('Y-m-d'),
            'district' => $barangay->municipality->district_id,
            'municipality' => $barangay->municipality_id,
            'barangay' => $barangay->id,
            'postal_code' => '6500',
            'electric_service_details' => '0101-0001',
            'membership_or' => 'OR-77',
            'membership_date' => '2020-01-01',
            'educational_backgrounds' => [
                ['educational_stage' => config('constants.educational_background')[0]['id'], 'name_of_school' => 'Tacloban NHS', 'degree_received' => '', 'year_graduated' => '2005'],
            ],
            'has_tesda' => '1',
            'course_title' => 'EIM NC II',
            'certificate_no' => 'NC-1',
            'has_rme' => '0',
            'has_ree' => '0',
        ], $overrides);
    }

    public function test_guest_and_users_without_permission_are_blocked(): void
    {
        $this->get(route('electrician.index'))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions();
        $this->get(route('electrician.index'))->assertForbidden();
        $this->get(route('electricianComplaintIndex'))->assertForbidden();
        $this->get(route('electricianActivityIndex'))->assertForbidden();
        $this->get(route('fetchElectricians'))->assertForbidden();
    }

    public function test_index_lists_searches_and_filters_by_status(): void
    {
        $this->actingAsUserWithPermissions(['electrician-list']);
        $this->createElectrician(['last_name' => 'Approvedson']);
        $this->createElectrician(['last_name' => 'Pendingson', 'application_status' => Electrician::STATUS_PENDING, 'date_of_application' => null]);

        $this->get(route('electrician.index'))->assertOk()->assertSee('Approvedson')->assertSee('Pendingson');
        $this->get(route('electrician.index', ['search' => 'Pending']))->assertOk()->assertSee('Pendingson')->assertDontSee('Approvedson');
        $this->get(route('electrician.index', ['status' => Electrician::STATUS_APPROVED]))->assertOk()->assertSee('Approvedson')->assertDontSee('Pendingson');
    }

    public function test_store_saves_the_application_with_its_address_account_and_schools(): void
    {
        $user = $this->actingAsUserWithPermissions(['electrician-create']);

        $this->get(route('electrician.create'))->assertOk();
        $this->post(route('electrician.store'), $this->validPayload())->assertRedirect(route('electrician.index'));

        $electrician = Electrician::firstOrFail();
        $this->assertSame(now()->year.'-0001', $electrician->control_number);
        $this->assertSame($user->id, (int) $electrician->created_by);
        $this->assertSame('09181234567', $electrician->primary_contact_no);
        $this->assertSame('EIM NC II', $electrician->tesda_course_title);
        $this->assertNull($electrician->rme_license_no);
        $this->assertSame('6500', (string) $electrician->address->postal_code);
        $this->assertSame('0101-0001', $electrician->accountDetail->account_no);
        $this->assertSame('Tacloban NHS', $electrician->educationalBackgrounds->first()->name_of_school);
    }

    public function test_numbers_follow_the_shared_yearly_counter(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create']);
        $this->createElectrician();
        $this->createElectrician()->delete();

        $this->post(route('electrician.store'), $this->validPayload())->assertRedirect();

        $this->assertSame(now()->year.'-0003', Electrician::latest('id')->first()->control_number);
    }

    public function test_store_enforces_the_status_contact_and_address_rules(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create']);
        $otherBarangay = Barangay::factory()->create();

        $this->post(route('electrician.store'), $this->validPayload(['date_of_application' => null]))->assertSessionHasErrors('date_of_application');
        $this->post(route('electrician.store'), $this->validPayload(['application_status' => Electrician::STATUS_DISAPPROVED]))->assertSessionHasErrors('application_remarks');
        $this->post(route('electrician.store'), $this->validPayload(['contact_no' => '12345']))->assertSessionHasErrors('contact_no');
        $this->post(route('electrician.store'), $this->validPayload(['barangay' => $otherBarangay->id]))->assertSessionHasErrors('barangay');
        $this->post(route('electrician.store'), $this->validPayload(['course_title' => '']))->assertSessionHasErrors('course_title');

        $this->assertSame(0, Electrician::count());
    }

    public function test_update_keeps_the_creator_and_replaces_schools(): void
    {
        $creator = User::factory()->create();
        $electrician = $this->createElectrician(['created_by' => $creator->id]);
        $this->actingAsUserWithPermissions(['electrician-edit']);

        $this->get(route('electrician.edit', $electrician))->assertOk();
        $this->put(route('electrician.update', $electrician), $this->validPayload([
            'first_name' => 'Updated',
            'has_tesda' => '0',
            'educational_backgrounds' => [],
        ]))->assertRedirect(route('electrician.index'));

        $electrician->refresh();
        $this->assertSame('Updated', $electrician->first_name);
        $this->assertSame($creator->id, (int) $electrician->created_by);
        $this->assertNull($electrician->tesda_course_title);
        $this->assertSame(0, $electrician->educationalBackgrounds()->count());
        $this->assertNotNull($electrician->address);
    }

    public function test_disapproved_application_drops_the_application_date(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create']);

        $this->post(route('electrician.store'), $this->validPayload([
            'application_status' => Electrician::STATUS_DISAPPROVED,
            'application_remarks' => 'Incomplete requirements',
        ]))->assertRedirect();

        $electrician = Electrician::firstOrFail();
        $this->assertNull($electrician->date_of_application);
        $this->assertSame('Incomplete requirements', $electrician->application_status_remarks);
    }

    public function test_delete_is_blocked_while_complaints_or_attendance_exist(): void
    {
        $this->actingAsUserWithPermissions(['electrician-delete']);
        $withComplaint = $this->createElectrician();
        $this->createComplaint($withComplaint);
        $withAttendance = $this->createElectrician();
        $this->createActivity()->attendees()->attach($withAttendance->id);
        $unused = $this->createElectrician();

        $this->delete(route('electrician.destroy', $withComplaint))->assertSessionHas('error');
        $this->delete(route('electrician.destroy', $withAttendance))->assertSessionHas('error');
        $this->delete(route('electrician.destroy', $unused))->assertSessionHas('success');

        $this->assertNotSoftDeleted($withComplaint);
        $this->assertNotSoftDeleted($withAttendance);
        $this->assertSoftDeleted($unused);
    }

    public function test_complaints_page_shows_the_electrician_and_their_complaints(): void
    {
        $this->actingAsUserWithPermissions(['electrician-list']);
        $electrician = $this->createElectrician();
        $this->createComplaint($electrician, ['complainant_name' => 'Rosa Complainant']);

        $this->get(route('electricianComplaintView', $electrician))->assertOk()->assertSee('Rosa Complainant');
    }

    public function test_lookup_returns_select2_results(): void
    {
        $this->actingAsUserWithPermissions(['electrician-list']);
        $electrician = $this->createElectrician(['last_name' => 'Lookupson']);
        $this->createElectrician(['last_name' => 'Other']);

        $this->getJson(route('fetchElectricians', ['search' => 'Lookup']))
            ->assertOk()
            ->assertExactJson([
                'results' => [['id' => $electrician->id, 'text' => 'Lookupson, Juan ('.$electrician->control_number.')']],
                'pagination' => ['more' => false],
            ]);
    }

    public function test_masterlist_report_renders_a_pdf(): void
    {
        $this->actingAsUserWithPermissions(['electrician-list']);
        $this->createElectrician();

        $this->get(route('electricianMasterlistReport'))->assertOk();
        $this->get(route('electricianMasterlistReportPdf', ['district' => 'all', 'application_status' => Electrician::STATUS_APPROVED]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_number_migration_starts_after_the_highest_number_used(): void
    {
        $this->createElectrician();
        DB::table('barangay_electricians')->update(['control_number' => now()->year.'-0041']);
        DB::table('document_number_sequences')->delete();

        (require database_path('migrations/2026_12_18_100100_start_electrician_number_sequences.php'))->up();

        $this->assertSame(now()->year.'-0042', $this->createElectrician()->control_number);
    }

    public function test_account_lookup_reads_billing_and_the_membership_or_date(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create']);
        Schema::connection('sqlSrvBilling')->create('Consumers Table', function (Blueprint $table) {
            $table->string('Accnt No');
            $table->string('Name')->nullable();
            $table->string('Address')->nullable();
            $table->string('OR No')->nullable();
        });
        Schema::connection('sqlSrvMembership')->table('Consumer Masterdatabase Table', function (Blueprint $table) {
            $table->string('OR No')->nullable();
            $table->dateTime('OR No Issued')->nullable();
        });
        DB::connection('sqlSrvBilling')->table('Consumers Table')->insert([
            ['Accnt No' => '0101-0001', 'Name' => 'JUAN', 'Address' => 'PALO', 'OR No' => 'OR-1 '],
            ['Accnt No' => '0202-0002', 'Name' => 'PEDRO', 'Address' => 'TANAUAN', 'OR No' => null],
        ]);
        DB::connection('sqlSrvMembership')->table('Consumer Masterdatabase Table')->insert(['OR No' => 'OR-1', 'OR No Issued' => '2019-06-30 00:00:00']);

        $this->getJson(route('fetchAllAccounts', ['search' => '0101']))
            ->assertOk()
            ->assertExactJson([
                'results' => [['id' => '0101-0001', 'text' => '0101-0001 | JUAN | PALO', 'or_no' => 'OR-1', 'or_no_date' => '2019-06-30']],
                'pagination' => ['more' => false],
            ]);
        $this->getJson(route('fetchAllAccounts'))->assertOk()->assertJsonCount(2, 'results')->assertJsonPath('results.1.or_no_date', null);
    }
}
