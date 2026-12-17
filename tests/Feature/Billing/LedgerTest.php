<?php

namespace Tests\Feature\Billing;

use App\Models\ChangeMeterRequest;
use App\Services\Billing\ConsumerLedgerService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesChangeMeterRecords;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class LedgerTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesChangeMeterRecords, InsertsPlaceholderRows;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpChangeMeterRecords();

        Schema::connection('sqlSrvBilling')->table('Consumers Table', function (Blueprint $table) {
            foreach (['Name', 'Address', 'Cons Type', 'Acct Stat', 'Noma', 'Seq-No', 'Book No', 'LFflag', 'LFdate', 'LatestDateRdng', 'Date'] as $column) {
                $table->string($column)->nullable();
            }
        });

        Schema::connection('sqlSrvBilling')->create('Ledger Table', function (Blueprint $table) {
            $table->string('BillNo');
            $table->string('Account No');
            foreach (['BillDate', 'DueDate', 'Billed', 'PaidOR'] as $column) {
                $table->string($column)->nullable();
            }
            foreach (['HisPrev', 'Present Reading', 'KWH Used', 'BillAmt'] as $column) {
                $table->decimal($column, 12, 2)->nullable();
            }
        });

        Schema::connection('sqlSrvHistory')->create('History Table', function (Blueprint $table) {
            $table->increments('Hiskey');
            $table->string('Account No');
            $table->string('YearMonth');
            $table->decimal('KWH Used', 12, 2);
        });

        $this->actingAsUserWithPermissions([]);
    }

    private function addConsumer(string $accountNumber, string $name, array $attributes = []): void
    {
        DB::connection('sqlSrvBilling')->table('Consumers Table')->insert($attributes + [
            'Accnt No' => $accountNumber,
            'Name' => $name,
            'Address' => 'BRGY. SAN ISIDRO, ORMOC',
            'Serial No' => 'SN-'.$accountNumber,
            'Acct Stat' => '1',
        ]);
    }

    private function addBill(string $accountNumber, string $billNumber, float $amount, ?string $paidOr, string $dueDate): void
    {
        DB::connection('sqlSrvBilling')->table('Ledger Table')->insert([
            'BillNo' => $billNumber, 'Account No' => $accountNumber, 'BillDate' => $dueDate, 'DueDate' => $dueDate,
            'Billed' => 'READER', 'PaidOR' => $paidOr, 'HisPrev' => 100, 'Present Reading' => 150, 'KWH Used' => 50, 'BillAmt' => $amount,
        ]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        auth()->logout();

        $this->get(route('ledger.index'))->assertRedirect(route('login'));
    }

    public function test_any_logged_in_user_sees_the_search_box(): void
    {
        $this->get(route('ledger.index'))->assertOk()->assertSee('Account no., name or meter no.');
    }

    public function test_several_matches_show_a_list_to_pick_from(): void
    {
        $this->addConsumer('0101000001', 'SANTOS, MARIA');
        $this->addConsumer('0101000002', 'SANTOS, PEDRO', ['Acct Stat' => '0']);
        $this->addConsumer('0101000003', 'REYES, ANA');

        $this->get(route('ledger.index', ['search' => 'santos']))
            ->assertOk()
            ->assertSee('2 accounts found')
            ->assertSee('SANTOS, MARIA')
            ->assertSee('SANTOS, PEDRO')
            ->assertSee('01-0100-0002')
            ->assertSee('Inactive')
            ->assertDontSee('REYES, ANA');
    }

    public function test_one_match_opens_the_account(): void
    {
        $this->addConsumer('0101000003', 'REYES, ANA');

        $this->get(route('ledger.index', ['search' => 'SN-0101000003']))
            ->assertRedirect(route('ledger.index', ['account' => '0101000003', 'search' => 'SN-0101000003']));
    }

    public function test_an_account_no_with_dashes_finds_the_exact_account(): void
    {
        $this->addConsumer('0101000003', 'REYES, ANA');
        $this->addConsumer('0101000030', 'OTHER, PERSON');

        $this->get(route('ledger.index', ['search' => '01-0100-0003']))
            ->assertRedirect(route('ledger.index', ['account' => '0101000003', 'search' => '01-0100-0003']));
    }

    public function test_no_match_says_so(): void
    {
        $this->get(route('ledger.index', ['search' => 'nobody']))->assertOk()->assertSee('No accounts match your search.');
    }

    public function test_the_account_page_shows_bills_paid_status_and_unpaid_total(): void
    {
        $this->addConsumer('0101000003', 'REYES, ANA', ['LatestDateRdng' => '2026-11-05', 'Date' => '2010-02-01', 'Acct Stat' => '1']);
        $this->addBill('0101000003', 'B1', 1234.5, 'OR-555', '2026-10-15');
        $this->addBill('0101000003', 'B2', 800, null, '2026-11-15');
        $this->addBill('0101000003', 'B3', 200.25, '  ', '2026-12-15');

        $this->get(route('ledger.index', ['account' => '0101000003']))
            ->assertOk()
            ->assertSee('REYES, ANA')
            ->assertSee('01-0100-0003')
            ->assertSee('Active')
            ->assertSee('₱1,234.50', false)
            ->assertSee('OR OR-555')
            ->assertSee('2 unpaid · ₱1,000.25', false)
            ->assertSee('Nov 05, 2026')
            ->assertSee('Feb 01, 2010');
    }

    public function test_the_chart_has_one_point_per_month_using_the_latest_posting(): void
    {
        $history = DB::connection('sqlSrvHistory')->table('History Table');
        $history->insert(['Account No' => '0101000003', 'YearMonth' => '202611', 'KWH Used' => 90]);
        $history->insert(['Account No' => '0101000003', 'YearMonth' => '202610', 'KWH Used' => 70]);
        $history->insert(['Account No' => '0101000003', 'YearMonth' => '202611', 'KWH Used' => 95]);
        $history->insert(['Account No' => '0101000099', 'YearMonth' => '202611', 'KWH Used' => 999]);

        $this->assertSame([
            ['month' => '2026-10-01', 'kwh' => 70],
            ['month' => '2026-11-01', 'kwh' => 95],
        ], app(ConsumerLedgerService::class)->monthlyKwh('0101000003'));
    }

    public function test_the_account_page_links_its_change_meter_requests(): void
    {
        $this->addConsumer(self::ACCOUNT_NUMBER, 'DELA CRUZ, JUAN');
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED]);

        $this->get(route('ledger.index', ['account' => self::ACCOUNT_NUMBER]))
            ->assertOk()
            ->assertSee($changeMeterRequest->control_no)
            ->assertSee(route('viewCM', $changeMeterRequest->id), false);
    }

    public function test_an_unknown_account_goes_back_to_the_search_with_a_message(): void
    {
        $this->get(route('ledger.index', ['account' => '0101999999']))
            ->assertRedirect(route('ledger.index'))
            ->assertSessionHas('error');
    }

    public function test_old_search_links_still_open_the_account(): void
    {
        $this->get(route('ledger.search', ['account_no' => '0101000003']))->assertRedirect(route('ledger.index', ['account' => '0101000003']));
        $this->get(route('ledger.search', ['serial_no' => 'SN-1']))->assertRedirect(route('ledger.index', ['search' => 'SN-1']));
    }

    public function test_the_map_loads_only_with_coordinates_and_a_configured_key(): void
    {
        config(['services.google_maps.key' => 'test-map-key']);
        $this->addConsumer('0101000003', 'REYES, ANA', ['latitude' => '11.0406', 'longitude' => '124.6035']);
        $this->addConsumer('0101000004', 'NO MAP, PERSON');

        $this->get(route('ledger.index', ['account' => '0101000003']))->assertSee('maps.googleapis.com/maps/api/js?key=test-map-key', false);
        $this->get(route('ledger.index', ['account' => '0101000004']))
            ->assertDontSee('maps.googleapis.com', false)
            ->assertSee('No location coordinates for this account.');
    }
}
