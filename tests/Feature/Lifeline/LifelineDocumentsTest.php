<?php

namespace Tests\Feature\Lifeline;

use App\Models\Lifeline;
use App\Services\Lifeline\LifelineControlNumberGenerator;
use App\Services\Numbering\DocumentNumberSequence;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesLifelineRecords;
use Tests\DatabaseTestCase;

class LifelineDocumentsTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesLifelineRecords;

    public function test_certificate_is_printed_for_approved_and_untagged_lifelines_only(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-list']);
        $pendingLifeline = $this->createLifeline(['account_no' => '0001']);
        $approvedFourPs = $this->createLifeline(['account_no' => '0002', 'application_status' => Lifeline::STATUS_APPROVED]);
        $approvedNonFourPs = $this->createLifeline([
            'account_no' => '0003', 'application_status' => Lifeline::STATUS_APPROVED, 'pppp_id' => null,
            'swdo_certificate_no' => 'S-1', 'validity_period_from' => '2026-01-01', 'validity_period_to' => '2026-12-31',
        ]);
        $oldUntagged = $this->createLifeline(['account_no' => '0004', 'application_status' => Lifeline::STATUS_UNTAGGED, 'approved_date' => '2026-06-15 08:00:00']);

        $this->get(route('lifelineCoverageCertificate', $pendingLifeline))->assertRedirect(route('lifeline.index'))->assertSessionHas('error');
        $this->get(route('lifelineCoverageCertificate', $approvedFourPs))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('lifelineCoverageCertificate', $approvedNonFourPs))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('lifelineCoverageCertificate', $oldUntagged))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame('2026-06-15', $oldUntagged->untaggedOn()->format('Y-m-d'));
    }

    public function test_report_counts_approved_and_untagged_4ps_and_non_4ps_in_the_period(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-list']);
        $approvedFourPs = $this->createLifeline(['account_no' => '0001', 'application_status' => Lifeline::STATUS_APPROVED, 'date_of_application' => '2026-03-01']);
        $this->createLifeline(['account_no' => '0002', 'application_status' => Lifeline::STATUS_APPROVED, 'pppp_id' => null, 'date_of_application' => '2026-03-02']);
        $this->createLifeline(['account_no' => '0003', 'application_status' => Lifeline::STATUS_UNTAGGED, 'date_of_application' => '2026-03-03']);
        $this->createLifeline(['account_no' => '0004', 'application_status' => Lifeline::STATUS_APPROVED, 'date_of_application' => '2025-03-01']);
        $this->createLifeline(['account_no' => '0005', 'application_status' => Lifeline::STATUS_APPROVED, 'date_of_application' => '2026-03-04'])->delete();
        $this->createLifeline(['account_no' => '0006', 'date_of_application' => '2026-03-05']);

        $this->get(route('lifeline.report'))->assertOk();
        $this->get(route('lifeline.generate.report'))->assertSessionHasErrors(['date_from', 'date_to']);

        $this->get(route('lifeline.generate.report', ['date_from' => '2026-01-01', 'date_to' => '2026-12-31']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->assertReportCounts(['date_from' => '2026-01-01', 'date_to' => '2026-12-31'], 2, 1);
        $this->assertReportCounts(['date_from' => '2026-01-01', 'date_to' => '2026-12-31', 'status_type' => Lifeline::STATUS_APPROVED], 1, 1);
        $this->assertReportCounts(['date_from' => '2026-01-01', 'date_to' => '2026-12-31', 'status_type' => Lifeline::STATUS_UNTAGGED], 1, 0);
        $this->assertReportCounts(['date_from' => '2026-01-01', 'date_to' => '2026-12-31', 'district' => $approvedFourPs->district_id], 1, 0);
    }

    public function test_account_search_reads_billing_and_disables_accounts_with_an_open_application(): void
    {
        $this->actingAsUserWithPermissions(['lifeline-create']);
        $this->createBillingConsumersTable();
        $this->createBillingAccount('0101-0001', ['Name' => 'JUAN', 'Address' => 'PALO']);
        $this->createBillingAccount('0101-0002', ['Name' => 'PEDRO', 'Address' => 'TANAUAN']);
        $this->createBillingAccount('0101-0003', ['Name' => 'ROSA', 'Address' => 'DULAG']);
        $this->createLifeline(['account_no' => '0101-0002', 'control_no' => '2026-0008']);
        $this->createLifeline(['account_no' => '0101-0003', 'application_status' => Lifeline::STATUS_UNTAGGED]);

        $this->getJson(route('fetchAccounts', ['search' => '0101']))
            ->assertOk()
            ->assertExactJson([
                'results' => [
                    ['id' => '0101-0001', 'text' => '0101-0001 | JUAN | PALO', 'disabled' => false],
                    ['id' => '0101-0002', 'text' => '0101-0002 | PEDRO | TANAUAN (has a Pending application 2026-0008)', 'disabled' => true],
                    ['id' => '0101-0003', 'text' => '0101-0003 | ROSA | DULAG', 'disabled' => false],
                ],
                'pagination' => ['more' => false],
            ]);
    }

    public function test_migration_starts_the_counter_after_the_highest_control_number(): void
    {
        $this->createLifeline(['control_no' => '2026-0041', 'account_no' => '0001']);
        $this->createLifeline(['control_no' => '2026-0007', 'account_no' => '0002'])->delete();
        $this->createLifeline(['control_no' => '2025-0300', 'account_no' => '0003']);
        DB::table(DocumentNumberSequence::TABLE)->where('document_type', LifelineControlNumberGenerator::DOCUMENT_TYPE)->delete();

        (require database_path('migrations/2026_12_19_100000_start_lifeline_control_number_sequence.php'))->up();

        $this->assertSame('2026-0042', app(LifelineControlNumberGenerator::class)->next(now()->setDate(2026, 5, 1)));
        $this->assertSame('2025-0301', app(LifelineControlNumberGenerator::class)->next(now()->setDate(2025, 5, 1)));
    }

    /** Renders the report's PDF view data and checks the two counts. */
    private function assertReportCounts(array $filters, int $expectedFourPsCount, int $expectedNonFourPsCount): void
    {
        $this->app['view']->composer('lifeline.report.generate_report_qualified', function ($view) use ($expectedFourPsCount, $expectedNonFourPsCount) {
            $this->assertSame($expectedFourPsCount, $view->getData()['fourPsCount']);
            $this->assertSame($expectedNonFourPsCount, $view->getData()['nonFourPsCount']);
        });

        $this->get(route('lifeline.generate.report', $filters))->assertOk();
        $this->app['view']->getDispatcher()->forget('composing: lifeline.report.generate_report_qualified');
    }
}
