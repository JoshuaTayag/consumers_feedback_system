<?php

namespace Tests\Feature\Electrician;

use App\Models\BarangayElectrician\ElectricianComplaint;
use App\Models\DataManagement\Barangay;
use App\Models\Electrician;
use App\Services\Electrician\ComplaintAttachmentStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesElectricianRecords;
use Tests\DatabaseTestCase;

class ElectricianComplaintTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesElectricianRecords;

    private string $legacyPublicRoot;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ComplaintAttachmentStorage::DISK);
        $this->legacyPublicRoot = storage_path('framework/testing/legacy-public-'.uniqid());
        File::ensureDirectoryExists($this->legacyPublicRoot.'/'.ComplaintAttachmentStorage::LEGACY_FOLDER);
        $this->app->instance(ComplaintAttachmentStorage::class, new ComplaintAttachmentStorage($this->legacyPublicRoot));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->legacyPublicRoot);

        parent::tearDown();
    }

    private function validPayload(Electrician $electrician, array $overrides = []): array
    {
        $barangay = Barangay::factory()->create();

        return array_merge([
            'complainant' => 'Maria Santos',
            'contact_no' => '09171112222',
            'district' => $barangay->municipality->district_id,
            'municipality' => $barangay->municipality_id,
            'barangay' => $barangay->id,
            'electrician' => $electrician->id,
            'nature_of_complaint' => (string) config('constants.nature_of_complaint_barangay_electrician')[0]['id'],
            'complaint_date' => now()->subDay()->format('Y-m-d'),
            'act_of_misconduct' => config('constants.act_of_misconduct')[0]['id'],
            'sanction_type' => ElectricianComplaint::SANCTION_REPRIMAND,
            'status_of_complaint' => ElectricianComplaint::STATUS_ONGOING,
        ], $overrides);
    }

    public function test_index_searches_by_complainant_or_electrician_and_filters_status(): void
    {
        $this->actingAsUserWithPermissions(['electrician-list']);
        $electrician = $this->createElectrician(['last_name' => 'Wirecutter']);
        $this->createComplaint($electrician, ['complainant_name' => 'Alpha Person']);
        $this->createComplaint($this->createElectrician(['last_name' => 'Other']), [
            'complainant_name' => 'Bravo Person',
            'status_of_complaint' => ElectricianComplaint::STATUS_RESOLVED,
        ]);

        $this->get(route('electricianComplaintIndex'))->assertOk()->assertSee('Alpha Person')->assertSee('Bravo Person');
        $this->get(route('electricianComplaintIndex', ['search' => 'Wirecut']))->assertOk()->assertSee('Alpha Person')->assertDontSee('Bravo Person');
        $this->get(route('electricianComplaintIndex', ['status' => ElectricianComplaint::STATUS_RESOLVED]))->assertOk()->assertSee('Bravo Person')->assertDontSee('Alpha Person');
    }

    public function test_store_saves_the_complaint_with_a_private_attachment(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create', 'electrician-list']);
        $electrician = $this->createElectrician();

        $this->get(route('electricianComplaintCreate'))->assertOk();
        $this->post(route('electricianComplaintStore'), $this->validPayload($electrician, [
            'attached_file' => UploadedFile::fake()->create('complaint.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('electricianComplaintIndex'));

        $complaint = ElectricianComplaint::firstOrFail();
        $this->assertSame(now()->year.'-0001', $complaint->control_number);
        $this->assertStringStartsWith(ComplaintAttachmentStorage::FOLDER.'/', $complaint->file_path);
        Storage::disk(ComplaintAttachmentStorage::DISK)->assertExists($complaint->file_path);

        $this->get(route('electricianComplaintAttachment', $complaint))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_attachment_needs_login_and_permission(): void
    {
        $complaint = $this->createComplaint($this->createElectrician(), ['file_path' => ComplaintAttachmentStorage::FOLDER.'/x.pdf']);

        $this->get(route('electricianComplaintAttachment', $complaint))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions();
        $this->get(route('electricianComplaintAttachment', $complaint))->assertForbidden();
    }

    public function test_old_public_attachments_still_open(): void
    {
        $this->actingAsUserWithPermissions(['electrician-list']);
        File::put($this->legacyPublicRoot.'/pdf/complaints/old.pdf', '%PDF-1.4 old');
        $complaint = $this->createComplaint($this->createElectrician(), ['file_path' => 'pdf/complaints/old.pdf']);

        $this->get(route('electricianComplaintAttachment', $complaint))->assertOk();
    }

    public function test_complaint_rules(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create']);
        $approved = $this->createElectrician();
        $pending = $this->createElectrician(['application_status' => Electrician::STATUS_PENDING]);

        $this->post(route('electricianComplaintStore'), $this->validPayload($pending))->assertSessionHasErrors('electrician');
        $this->post(route('electricianComplaintStore'), $this->validPayload($approved, ['nature_of_complaint' => 'others']))->assertSessionHasErrors('other_complaint');
        $this->post(route('electricianComplaintStore'), $this->validPayload($approved, ['sanction_type' => ElectricianComplaint::SANCTION_SUSPENSION]))->assertSessionHasErrors(['suspension_from', 'suspension_to']);
        $this->post(route('electricianComplaintStore'), $this->validPayload($approved, ['sanction_type' => ElectricianComplaint::SANCTION_REVOCATION]))->assertSessionHasErrors('revocation_date');
        $this->post(route('electricianComplaintStore'), $this->validPayload($approved, ['status_of_complaint' => ElectricianComplaint::STATUS_UNRESOLVED]))->assertSessionHasErrors('status_explanation');
        $this->post(route('electricianComplaintStore'), $this->validPayload($approved, ['attached_file' => UploadedFile::fake()->create('photo.jpg', 10, 'image/jpeg')]))->assertSessionHasErrors('attached_file');

        $this->assertSame(0, ElectricianComplaint::count());
    }

    public function test_update_keeps_created_at_and_replaces_the_attachment(): void
    {
        $this->actingAsUserWithPermissions(['electrician-edit']);
        $electrician = $this->createElectrician();
        Storage::disk(ComplaintAttachmentStorage::DISK)->put(ComplaintAttachmentStorage::FOLDER.'/previous.pdf', 'old');
        $complaint = $this->createComplaint($electrician, ['file_path' => ComplaintAttachmentStorage::FOLDER.'/previous.pdf']);
        $complaint->forceFill(['created_at' => now()->subYear()])->saveQuietly();
        $originalCreatedAt = $complaint->fresh()->created_at;

        $this->get(route('electricianComplaintEdit', $complaint))->assertOk();
        $this->put(route('electricianComplaintUpdate', $complaint), $this->validPayload($electrician, [
            'complainant' => 'Changed Name',
            'nature_of_complaint' => 'others',
            'other_complaint' => 'Overcharging',
            'attached_file' => UploadedFile::fake()->create('new.pdf', 50, 'application/pdf'),
        ]))->assertRedirect(route('electricianComplaintIndex'));

        $complaint->refresh();
        $this->assertSame('Changed Name', $complaint->complainant_name);
        $this->assertNull($complaint->nature_of_complaint);
        $this->assertSame('Overcharging', $complaint->natureLabel());
        $this->assertTrue($originalCreatedAt->equalTo($complaint->created_at));
        Storage::disk(ComplaintAttachmentStorage::DISK)->assertMissing(ComplaintAttachmentStorage::FOLDER.'/previous.pdf');
        Storage::disk(ComplaintAttachmentStorage::DISK)->assertExists($complaint->file_path);
    }

    public function test_editing_keeps_an_electrician_who_is_no_longer_approved(): void
    {
        $this->actingAsUserWithPermissions(['electrician-edit']);
        $electrician = $this->createElectrician();
        $complaint = $this->createComplaint($electrician);
        $electrician->update(['application_status' => Electrician::STATUS_PENDING]);

        $this->put(route('electricianComplaintUpdate', $complaint), $this->validPayload($electrician))->assertSessionHasNoErrors();
    }

    public function test_destroy_soft_deletes_the_complaint(): void
    {
        $this->actingAsUserWithPermissions(['electrician-delete']);
        $complaint = $this->createComplaint($this->createElectrician());

        $this->delete(route('electricianComplaintDelete', $complaint))->assertRedirect(route('electricianComplaintIndex'));

        $this->assertSoftDeleted($complaint);
    }

    public function test_move_command_moves_old_public_attachments_to_private_storage(): void
    {
        File::put($this->legacyPublicRoot.'/pdf/complaints/legacy.pdf', '%PDF-1.4 legacy');
        $electrician = $this->createElectrician();
        $movedComplaint = $this->createComplaint($electrician, ['file_path' => 'pdf/complaints/legacy.pdf']);
        $missingComplaint = $this->createComplaint($electrician, ['file_path' => 'pdf/complaints/missing.pdf']);

        $this->artisan('electrician:move-complaint-attachments')
            ->expectsOutputToContain('Moved 1 complaint attachment')
            ->expectsOutputToContain('1 file could not be found')
            ->assertSuccessful();

        $movedComplaint->refresh();
        $this->assertStringStartsWith(ComplaintAttachmentStorage::FOLDER.'/', $movedComplaint->file_path);
        Storage::disk(ComplaintAttachmentStorage::DISK)->assertExists($movedComplaint->file_path);
        $this->assertFileDoesNotExist($this->legacyPublicRoot.'/pdf/complaints/legacy.pdf');
        $this->assertSame('pdf/complaints/missing.pdf', $missingComplaint->fresh()->file_path);
    }
}
