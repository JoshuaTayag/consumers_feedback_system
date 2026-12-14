<?php

namespace Tests\Feature\ServiceConnectOrder;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class ServiceConnectOrderIndexTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    private const LEGACY_TABLE = 'Service Connect Table';

    protected function setUp(): void
    {
        parent::setUp();

        Schema::connection('sqlSrvHousewiring')->create(self::LEGACY_TABLE, function (Blueprint $table) {
            $table->increments('application_id');
            $table->string('SCONo')->nullable();
            $table->string('Lastname')->nullable();
            $table->string('Firstname')->nullable();
            $table->string('MiddleName')->nullable();
            $table->string('Spouse')->nullable();
            $table->string('Sitio')->nullable();
            $table->string('Brgy')->nullable();
            $table->string('Municipality')->nullable();
            $table->string('MeterNo')->nullable();
            $table->dateTime('Date Installed')->nullable();
            $table->dateTime('ProcessDate')->nullable();
            $table->string('Remarks')->nullable();
            $table->dateTime('deleted_at')->nullable();
        });
    }

    private function insertLegacyOrder(array $attributes): void
    {
        DB::connection('sqlSrvHousewiring')->table(self::LEGACY_TABLE)->insert($attributes + [
            'Lastname' => 'DELA CRUZ',
            'Firstname' => 'JUAN',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('service-connect-order.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAsUserWithPermissions();

        $this->get(route('service-connect-order.index'))->assertForbidden();
    }

    public function test_index_lists_only_five_or_six_digit_sco_numbers_newest_first(): void
    {
        $this->actingAsUserWithPermissions(['service-connect-order-list']);
        $this->insertLegacyOrder(['SCONo' => '185826', 'Lastname' => 'OLDER', 'MiddleName' => 'MID', 'Sitio' => 'SITIO 1', 'Brgy' => 'BRGY A', 'Municipality' => 'TOWN', 'MeterNo' => 'MTR-1', 'Date Installed' => '2024-03-05 00:00:00']);
        $this->insertLegacyOrder(['SCONo' => '54321', 'Lastname' => 'FIVEDIGITS']);
        $this->insertLegacyOrder(['SCONo' => ' 185827 ', 'Lastname' => 'NEWEST']);
        $this->insertLegacyOrder(['SCONo' => 'h0001', 'Lastname' => 'LETTERPREFIX']);
        $this->insertLegacyOrder(['SCONo' => 'CM0001', 'Lastname' => 'CHANGEMETER']);
        $this->insertLegacyOrder(['SCONo' => '1234', 'Lastname' => 'FOURDIGITS']);
        $this->insertLegacyOrder(['SCONo' => '1234567', 'Lastname' => 'SEVENDIGITS']);
        $this->insertLegacyOrder(['SCONo' => '18582A', 'Lastname' => 'MIXEDCHARS']);
        $this->insertLegacyOrder(['SCONo' => '185828', 'Lastname' => 'DELETED', 'deleted_at' => '2024-01-01 00:00:00']);

        $this->get(route('service-connect-order.index'))
            ->assertOk()
            ->assertSeeInOrder(['NEWEST', 'FIVEDIGITS', 'OLDER'])
            ->assertSee('OLDER, JUAN MID')
            ->assertSee('SITIO 1, BRGY A, TOWN')
            ->assertSee('Mar 05, 2024')
            ->assertDontSee('LETTERPREFIX')
            ->assertDontSee('CHANGEMETER')
            ->assertDontSee('FOURDIGITS')
            ->assertDontSee('SEVENDIGITS')
            ->assertDontSee('MIXEDCHARS')
            ->assertDontSee('DELETED');
    }

    public function test_index_filters_by_sco_no_name_and_meter_no(): void
    {
        $this->actingAsUserWithPermissions(['service-connect-order-list']);
        $this->insertLegacyOrder(['SCONo' => '111111', 'Lastname' => 'SANTOS', 'Firstname' => 'MARIA', 'MeterNo' => 'AAA-1']);
        $this->insertLegacyOrder(['SCONo' => '222222', 'Lastname' => 'REYES', 'Firstname' => 'PEDRO', 'MeterNo' => 'BBB-2']);

        $this->get(route('service-connect-order.index', ['sco_no' => '1111']))->assertSee('SANTOS')->assertDontSee('REYES');
        $this->get(route('service-connect-order.index', ['name' => 'PEDRO']))->assertSee('REYES')->assertDontSee('SANTOS');
        $this->get(route('service-connect-order.index', ['name' => 'SANTOS']))->assertSee('SANTOS')->assertDontSee('REYES');
        $this->get(route('service-connect-order.index', ['meter_no' => 'BBB']))->assertSee('REYES')->assertDontSee('SANTOS');
    }

    public function test_search_is_kept_in_pagination_links(): void
    {
        $this->actingAsUserWithPermissions(['service-connect-order-list']);
        foreach (range(1, 16) as $number) {
            $this->insertLegacyOrder(['SCONo' => sprintf('1000%02d', $number), 'Lastname' => 'SANTOS']);
        }

        $this->get(route('service-connect-order.index', ['name' => 'SANTOS']))
            ->assertSee('name=SANTOS&amp;page=2', false);

        $this->get(route('service-connect-order.index', ['name' => 'SANTOS', 'page' => 2]))
            ->assertSee('<td>16</td>', false)
            ->assertSee('100001');
    }

    public function test_index_shows_an_empty_state(): void
    {
        $this->actingAsUserWithPermissions(['service-connect-order-list']);

        $this->get(route('service-connect-order.index'))->assertOk()->assertSee('No service connect orders found.');
    }

    public function test_unfinished_create_and_edit_pages_are_removed(): void
    {
        $this->actingAsUserWithPermissions(['service-connect-order-list', 'service-connect-order-create', 'service-connect-order-edit']);

        $this->get('/service-connect-order/create')->assertNotFound();
        $this->get('/service-connect-order/1/edit')->assertNotFound();
    }
}
