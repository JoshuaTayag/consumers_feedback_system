<?php

namespace Tests\Feature\UserManagement;

use App\Models\ChangeMeterLeadContractor;
use App\Models\Employee;
use App\Models\User;
use App\Services\UserManagement\EmployeeSignatureStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class EmployeeTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    private string $legacyPublicRoot;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(EmployeeSignatureStorage::DISK);
        $this->legacyPublicRoot = storage_path('framework/testing/legacy-public-'.uniqid());
        File::ensureDirectoryExists($this->legacyPublicRoot.'/'.EmployeeSignatureStorage::LEGACY_FOLDER);
        $this->app->instance(EmployeeSignatureStorage::class, new EmployeeSignatureStorage($this->legacyPublicRoot));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->legacyPublicRoot);

        parent::tearDown();
    }

    private function validPayload(User $linkedUser, array $overrides = []): array
    {
        return array_merge([
            'user_id' => $linkedUser->id,
            'prefix' => 'Engr.',
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Cruz',
            'suffix' => '',
            'position' => 'Area Manager',
            'signature_path' => UploadedFile::fake()->image('signature.png', 800, 300),
        ], $overrides);
    }

    private function createEmployee(array $attributes = []): Employee
    {
        return Employee::create(array_merge([
            'user_id' => User::factory()->create()->id,
            'first_name' => 'Maria',
            'last_name' => 'Reyes',
            'position' => 'Clerk',
        ], $attributes));
    }

    private function putLegacySignature(string $fileName): string
    {
        $legacyPath = EmployeeSignatureStorage::LEGACY_FOLDER.'/'.$fileName;
        File::put($this->legacyPublicRoot.'/'.$legacyPath, 'legacy-image');

        return $legacyPath;
    }

    public function test_users_without_permission_are_forbidden(): void
    {
        $this->actingAsUserWithPermissions([]);
        $employee = $this->createEmployee();

        $this->get(route('employee.index'))->assertForbidden();
        $this->get(route('employee.signature', $employee))->assertForbidden();
    }

    public function test_the_list_shows_and_searches_employees(): void
    {
        $this->actingAsUserWithPermissions(['employee-list']);
        $this->createEmployee(['first_name' => 'Maria', 'position' => 'Clerk']);
        $this->createEmployee(['first_name' => 'Pedro', 'last_name' => 'Lopez', 'position' => 'Lineman']);

        $this->get(route('employee.index'))->assertOk()->assertSee('Maria')->assertSee('Pedro');
        $this->get(route('employee.index', ['search' => 'Lineman']))->assertSee('Pedro')->assertDontSee('Maria');
    }

    public function test_an_employee_is_created_with_a_private_signature(): void
    {
        $this->actingAsUserWithPermissions(['employee-create']);
        $linkedUser = User::factory()->create();

        $this->post(route('employee.store'), $this->validPayload($linkedUser))->assertRedirect(route('employee.index'));

        $employee = Employee::where('user_id', $linkedUser->id)->firstOrFail();
        $this->assertSame('Area Manager', $employee->position);
        $this->assertStringStartsWith(EmployeeSignatureStorage::FOLDER.'/', $employee->signature_path);
        Storage::disk(EmployeeSignatureStorage::DISK)->assertExists($employee->signature_path);
        $this->assertNotNull($employee->signatureFilePath());
    }

    public function test_create_needs_a_signature_image_and_a_free_login(): void
    {
        $this->actingAsUserWithPermissions(['employee-create']);
        $alreadyLinked = $this->createEmployee();

        $this->post(route('employee.store'), $this->validPayload(User::factory()->create(), ['signature_path' => null]))
            ->assertSessionHasErrors('signature_path');
        $this->post(route('employee.store'), $this->validPayload(User::factory()->create(), ['signature_path' => UploadedFile::fake()->create('signature.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('signature_path');
        $this->post(route('employee.store'), $this->validPayload(User::factory()->create(), ['signature_path' => UploadedFile::fake()->image('big.png')->size(3000)]))
            ->assertSessionHasErrors('signature_path');
        $this->post(route('employee.store'), $this->validPayload($alreadyLinked->user))
            ->assertSessionHasErrors('user_id');
    }

    public function test_editing_without_a_new_signature_keeps_the_old_one(): void
    {
        $this->actingAsUserWithPermissions(['employee-edit']);
        Storage::disk(EmployeeSignatureStorage::DISK)->put(EmployeeSignatureStorage::FOLDER.'/old.jpg', 'old');
        $employee = $this->createEmployee(['signature_path' => EmployeeSignatureStorage::FOLDER.'/old.jpg']);

        $this->get(route('employee.edit', $employee))->assertOk()->assertSee('Current signature');

        $this->put(route('employee.update', $employee), $this->validPayload($employee->user, ['signature_path' => null]))
            ->assertRedirect(route('employee.index'));

        $employee->refresh();
        $this->assertSame('Cruz', $employee->last_name);
        $this->assertSame(EmployeeSignatureStorage::FOLDER.'/old.jpg', $employee->signature_path);
        Storage::disk(EmployeeSignatureStorage::DISK)->assertExists(EmployeeSignatureStorage::FOLDER.'/old.jpg');
    }

    public function test_a_new_signature_replaces_and_removes_the_old_one(): void
    {
        $this->actingAsUserWithPermissions(['employee-edit']);
        Storage::disk(EmployeeSignatureStorage::DISK)->put(EmployeeSignatureStorage::FOLDER.'/old.jpg', 'old');
        $employee = $this->createEmployee(['signature_path' => EmployeeSignatureStorage::FOLDER.'/old.jpg']);

        $this->put(route('employee.update', $employee), $this->validPayload($employee->user))->assertRedirect(route('employee.index'));

        $employee->refresh();
        $this->assertNotSame(EmployeeSignatureStorage::FOLDER.'/old.jpg', $employee->signature_path);
        Storage::disk(EmployeeSignatureStorage::DISK)->assertMissing(EmployeeSignatureStorage::FOLDER.'/old.jpg');
        Storage::disk(EmployeeSignatureStorage::DISK)->assertExists($employee->signature_path);
    }

    public function test_deleting_an_employee_removes_the_signature(): void
    {
        $this->actingAsUserWithPermissions(['employee-delete']);
        Storage::disk(EmployeeSignatureStorage::DISK)->put(EmployeeSignatureStorage::FOLDER.'/old.jpg', 'old');
        $employee = $this->createEmployee(['signature_path' => EmployeeSignatureStorage::FOLDER.'/old.jpg']);

        $this->delete(route('employee.destroy', $employee))->assertRedirect(route('employee.index'));

        $this->assertNull(Employee::find($employee->id));
        Storage::disk(EmployeeSignatureStorage::DISK)->assertMissing(EmployeeSignatureStorage::FOLDER.'/old.jpg');
    }

    public function test_the_signature_is_shown_to_employee_users_from_private_or_old_storage(): void
    {
        $this->actingAsUserWithPermissions(['employee-list']);
        Storage::disk(EmployeeSignatureStorage::DISK)->put(EmployeeSignatureStorage::FOLDER.'/new.jpg', 'new-image');
        $privateEmployee = $this->createEmployee(['signature_path' => EmployeeSignatureStorage::FOLDER.'/new.jpg']);
        $legacyEmployee = $this->createEmployee(['signature_path' => $this->putLegacySignature('legacy.jpg')]);
        $missingEmployee = $this->createEmployee(['signature_path' => EmployeeSignatureStorage::FOLDER.'/missing.jpg']);

        $this->get(route('employee.signature', $privateEmployee))->assertOk();
        $this->get(route('employee.signature', $legacyEmployee))->assertOk();
        $this->get(route('employee.signature', $missingEmployee))->assertNotFound();
    }

    public function test_the_move_command_moves_employee_signatures_but_keeps_team_lead_files(): void
    {
        $movedPath = $this->putLegacySignature('employee-only.jpg');
        $sharedPath = $this->putLegacySignature('shared.jpg');
        $movedEmployee = $this->createEmployee(['signature_path' => $movedPath]);
        $sharedEmployee = $this->createEmployee(['signature_path' => $sharedPath]);
        $missingEmployee = $this->createEmployee(['signature_path' => EmployeeSignatureStorage::LEGACY_FOLDER.'/missing.jpg']);
        ChangeMeterLeadContractor::forceCreate(['contractor_team_leader_full_name' => 'Team Lead', 'signature_path' => $sharedPath]);

        $this->artisan('employee:move-signatures')
            ->expectsOutputToContain('Moved 2 employee signatures')
            ->expectsOutputToContain('1 file could not be found')
            ->assertSuccessful();

        foreach ([$movedEmployee, $sharedEmployee] as $employee) {
            $employee->refresh();
            $this->assertStringStartsWith(EmployeeSignatureStorage::FOLDER.'/', $employee->signature_path);
            Storage::disk(EmployeeSignatureStorage::DISK)->assertExists($employee->signature_path);
        }

        $this->assertFileDoesNotExist($this->legacyPublicRoot.'/'.$movedPath);
        $this->assertFileExists($this->legacyPublicRoot.'/'.$sharedPath);
        $this->assertSame(EmployeeSignatureStorage::LEGACY_FOLDER.'/missing.jpg', $missingEmployee->fresh()->signature_path);
    }

    public function test_the_report_signature_image_prints_the_private_file(): void
    {
        Storage::disk(EmployeeSignatureStorage::DISK)->put(EmployeeSignatureStorage::FOLDER.'/new.jpg', 'new-image');
        $employee = $this->createEmployee(['signature_path' => EmployeeSignatureStorage::FOLDER.'/new.jpg']);

        $renderedImage = view('service_connect_order.change_meter.partials.report_signature_image', ['signatureFile' => $employee->signatureFilePath()])->render();
        $renderedBlank = view('service_connect_order.change_meter.partials.report_signature_image', ['signatureFile' => null])->render();

        $this->assertStringContainsString('<img src="'.e($employee->signatureFilePath()).'"', $renderedImage);
        $this->assertStringNotContainsString('<img', $renderedBlank);
    }
}
