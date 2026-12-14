<?php

namespace Tests\Feature\ChangeMeter;

use App\Models\ChangeMeterRequest;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesChangeMeterRecords;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

/**
 * List, view page, audit log, report and form lookups of change meter requests.
 */
class ChangeMeterPagesTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesChangeMeterRecords, InsertsPlaceholderRows;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpChangeMeterRecords();
    }

    /**
     * Fake the PDF builder and return what the report view received.
     */
    private function capturePdfData(): \ArrayObject
    {
        $capturedData = new \ArrayObject;

        Pdf::shouldReceive('loadView')->once()->andReturnUsing(function (string $viewName, array $viewData) use ($capturedData) {
            $capturedData->exchangeArray($viewData + ['viewName' => $viewName]);

            return Pdf::getFacadeRoot();
        });
        Pdf::shouldReceive('setPaper')->andReturnSelf();
        Pdf::shouldReceive('stream')->andReturn(response('pdf'));

        return $capturedData;
    }

    public function test_list_searches_and_filters_by_status(): void
    {
        $this->createChangeMeterRequest(['first_name' => 'ALMA', 'status' => null]);
        $this->createChangeMeterRequest(['first_name' => 'BENITO', 'status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->createChangeMeterRequest(['first_name' => 'CARLOS', 'status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED]);
        $this->actingAsUserWithPermissions(['change-meter-request-list']);

        $this->get(route('cm.search', ['search' => 'BENITO']))
            ->assertOk()
            ->assertViewHas('changeMeterRequests', fn ($requests) => $requests->pluck('first_name')->all() === ['BENITO']);

        $this->get(route('indexCM', ['status' => 'unacted']))
            ->assertViewHas('changeMeterRequests', fn ($requests) => $requests->pluck('first_name')->all() === ['ALMA']);

        $this->get(route('indexCM', ['status' => 'acted_completed', 'search' => 'ALMA']))
            ->assertViewHas('changeMeterRequests', fn ($requests) => $requests->isEmpty());
    }

    public function test_status_counts_split_by_status_and_day(): void
    {
        $this->createChangeMeterRequest(['status' => null, 'created_at' => now()]);
        $this->createChangeMeterRequest(['status' => null, 'created_at' => now()->subDay()]);
        $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_DISPATCHED, 'created_at' => now()->subDays(5)]);
        $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'created_at' => now()]);

        $statusCounts = ChangeMeterRequest::statusCounts();

        $this->assertSame(2, $statusCounts['total']['unacted']);
        $this->assertSame(1, $statusCounts['today']['unacted']);
        $this->assertSame(1, $statusCounts['yesterday']['unacted']);
        $this->assertSame(1, $statusCounts['old_transactions']['dispatched']);
        $this->assertSame(1, $statusCounts['today']['acted_completed']);
        $this->assertSame(0, $statusCounts['total']['acted_not_completed']);
    }

    public function test_view_page_and_audit_log_are_open_to_any_logged_in_user_but_print_is_not(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        $this->actingAs(User::factory()->create());

        $this->get(route('viewCM', $changeMeterRequest->id))
            ->assertOk()
            ->assertViewHas('changeMeterRequest', fn ($shownRequest) => $shownRequest->is($changeMeterRequest));
        $this->getJson(route('cmAuditLogs', $changeMeterRequest->id))->assertOk()->assertJson(['success' => true]);
        $this->get(route('printChangeMeterRequest', $changeMeterRequest->id))->assertForbidden();
        $this->get(route('viewReport'))->assertForbidden();
    }

    public function test_report_includes_the_whole_last_day_and_filters_by_status_date(): void
    {
        $this->createChangeMeterRequest(['first_name' => 'IN RANGE', 'status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'date_time_acted' => '2026-12-10 17:45:00', 'created_at' => '2026-11-01 08:00:00']);
        $this->createChangeMeterRequest(['first_name' => 'TOO LATE', 'status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'date_time_acted' => '2026-12-11 08:00:00']);
        $this->createChangeMeterRequest(['first_name' => 'NOT ACTED', 'status' => null, 'created_at' => '2026-12-05 08:00:00']);
        $this->actingAsUserWithPermissions(['change-meter-request-list']);
        $pdfData = $this->capturePdfData();

        $this->get(route('generateReport', ['app_status' => 2, 'date_from' => '2026-12-01', 'date_to' => '2026-12-10']))->assertOk();

        $this->assertSame('service_connect_order.change_meter.pdf_reports', $pdfData['viewName']);
        $this->assertSame(['IN RANGE'], $pdfData['changeMeterRequests']->pluck('first_name')->all());
    }

    public function test_report_with_all_statuses_applies_the_date_range_and_the_team_filter(): void
    {
        $teamLeadId = DB::table('change_meter_lead_contractors')->insertGetId(['contractor_team_leader_full_name' => 'TEAM ONE']);
        $this->insertPlaceholderRow('change_meter_contractors', ['first_name' => 'PEDRO', 'last_name' => 'REYES', 'status' => 1, 'team_leader_id' => $teamLeadId]);
        $teamCrewId = (int) DB::table('change_meter_contractors')->max('id');
        $otherCrewId = $this->createContractor();

        $this->createChangeMeterRequest(['first_name' => 'TEAM ONE JOB', 'crew' => $teamCrewId, 'created_at' => '2026-12-05 08:00:00']);
        $this->createChangeMeterRequest(['first_name' => 'OTHER TEAM JOB', 'crew' => $otherCrewId, 'created_at' => '2026-12-05 08:00:00']);
        $this->createChangeMeterRequest(['first_name' => 'OLD JOB', 'crew' => $teamCrewId, 'created_at' => '2026-10-05 08:00:00']);
        $this->actingAsUserWithPermissions(['change-meter-request-list']);
        $pdfData = $this->capturePdfData();

        $this->get(route('generateReport', ['app_status' => 0, 'date_from' => '2026-12-01', 'date_to' => '2026-12-31', 'contractor_id' => $teamLeadId]))->assertOk();

        $this->assertSame(['TEAM ONE JOB'], $pdfData['changeMeterRequests']->pluck('first_name')->all());
        $this->assertSame('TEAM ONE', $pdfData['contractor']->contractor_team_leader_full_name);
    }

    public function test_report_renders_with_missing_signatories_and_signature_images(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        $teamLead = (object) ['contractor_team_leader_full_name' => 'TEAM ONE', 'signature_path' => 'signatures/missing-file.png'];
        request()->merge(['contractor_id' => 1]); // the team lead block shows only for a team-filtered report

        $renderedReport = view('service_connect_order.change_meter.pdf_reports', [
            'changeMeterRequests' => collect([$changeMeterRequest]),
            'signaturesByRequest' => collect(),
            'contractor' => $teamLead,
            'checkedBy' => null,
            'notedBy' => null,
            'approvedBy' => null,
        ])->render();

        $this->assertStringContainsString('TEAM ONE', $renderedReport);
        $this->assertStringNotContainsString('missing-file.png', $renderedReport);
        $this->assertStringContainsString('_________________________', $renderedReport);
    }

    public function test_report_rejects_an_end_date_before_the_start_date(): void
    {
        $this->actingAsUserWithPermissions(['change-meter-request-list']);

        $this->get(route('generateReport', ['date_from' => '2026-12-10', 'date_to' => '2026-12-01']))
            ->assertSessionHasErrors('date_to');
    }

    public function test_serial_number_lookup_lists_only_meters_that_can_still_be_assigned(): void
    {
        // A meter given back by a "not completed" posting can be assigned again
        $changeMeterRequest = $this->createChangeMeterRequest(['status' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED]);
        $inventory = $this->assignInventoryMeter($changeMeterRequest);
        DB::table('kwh_meter_request_serial_numbers')->update(['status' => 1, 'action_status' => false]);
        $this->actingAsUserWithPermissions(['change-meter-request-edit']);

        $this->getJson(route('kwhMeterSerialNumbers', ['control_no' => $inventory['kwhMeterRequestId']]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.serial_number', 'NEW-METER-9');

        DB::table('kwh_meter_request_serial_numbers')->update(['action_status' => true]);

        $this->getJson(route('kwhMeterSerialNumbers', ['control_no' => $inventory['kwhMeterRequestId']]))
            ->assertJsonCount(0, 'data');
    }

    public function test_lookups_need_a_change_meter_permission(): void
    {
        $this->actingAs(User::factory()->create());

        $this->getJson(route('kwhMeterSerialNumbers', ['control_no' => 1]))->assertForbidden();
        $this->getJson(route('meterSealDetails', ['meter_id' => 1]))->assertForbidden();
        $this->postJson(route('validateMeterPosting'), ['meter_no' => 'X'])->assertForbidden();
    }

    public function test_posting_duplicate_check_finds_an_already_posted_meter(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest(['new_meter_no' => 'NEW-METER-9', 'status' => ChangeMeterRequest::STATUS_ACTED_COMPLETED]);
        $this->insertPlaceholderRow('posted_meters_history', ['sco_no' => $changeMeterRequest->control_no, 'new_meter_no' => 'NEW-METER-9', 'leyeco_seal_no' => 'L5-9']);
        $this->actingAsUserWithPermissions(['change-meter-request-post']);

        $this->postJson(route('validateMeterPosting'), ['meter_no' => 'NEW-METER-9'])->assertExactJson(['not_unique', $changeMeterRequest->control_no]);
        $this->postJson(route('validateMeterPosting'), ['seal_no' => 'L5-9'])->assertExactJson(['not_unique', $changeMeterRequest->control_no]);
        $this->postJson(route('validateMeterPosting'), ['meter_no' => 'UNUSED'])->assertExactJson(['unique', null]);
    }
}
