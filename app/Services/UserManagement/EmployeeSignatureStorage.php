<?php

namespace App\Services\UserManagement;

use App\Models\ChangeMeterLeadContractor;
use App\Models\Employee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

/**
 * Employee signatures live in private storage (storage/app/employee-signatures). They are shown
 * through a route that needs an employee permission and printed on the MRF and change meter PDFs.
 * Older uploads were saved in public/images/signatures; they are still found there until moved.
 * That folder is shared with team lead signatures, so an old file is only removed when nothing
 * else uses it.
 */
class EmployeeSignatureStorage
{
    public const DISK = 'local';

    public const FOLDER = 'employee-signatures';

    public const LEGACY_FOLDER = 'images/signatures';

    private const RESIZED_WIDTH = 600;

    private const JPG_QUALITY = 80;

    private readonly string $publicRootPath;

    public function __construct(?string $publicRootPath = null)
    {
        $this->publicRootPath = $publicRootPath ?? public_path();
    }

    /** Resizes the upload to a 600px wide JPG, saves it and returns the path to store on the employee. */
    public function store(UploadedFile $signatureUpload): string
    {
        $resizedSignature = Image::make($signatureUpload)
            ->resize(self::RESIZED_WIDTH, null, fn ($constraint) => $constraint->aspectRatio())
            ->encode('jpg', self::JPG_QUALITY);

        $signaturePath = self::FOLDER.'/'.Str::uuid().'.jpg';
        Storage::disk(self::DISK)->put($signaturePath, (string) $resizedSignature);

        return $signaturePath;
    }

    public function delete(?string $signaturePath): void
    {
        if ($signaturePath === null || $signaturePath === '') {
            return;
        }

        if (! $this->isLegacyPath($signaturePath)) {
            Storage::disk(self::DISK)->delete($signaturePath);

            return;
        }

        if (! $this->isUsedByOthers($signaturePath)) {
            File::delete($this->legacyAbsolutePath($signaturePath));
        }
    }

    /** Full path of the file on disk (for the PDFs), or null when there is none. */
    public function absolutePath(?string $signaturePath): ?string
    {
        if ($signaturePath === null || $signaturePath === '') {
            return null;
        }

        if ($this->isLegacyPath($signaturePath)) {
            $legacyAbsolutePath = $this->legacyAbsolutePath($signaturePath);

            return File::isFile($legacyAbsolutePath) ? $legacyAbsolutePath : null;
        }

        return Storage::disk(self::DISK)->exists($signaturePath) ? Storage::disk(self::DISK)->path($signaturePath) : null;
    }

    public function isLegacyPath(string $signaturePath): bool
    {
        return Str::startsWith(ltrim($signaturePath, '/'), self::LEGACY_FOLDER.'/');
    }

    /**
     * Copies an old public signature into private storage and removes the public file when no
     * team lead or other employee uses it. Returns the new path, or null when the old file is missing.
     */
    public function moveLegacyFile(string $signaturePath): ?string
    {
        $legacyAbsolutePath = $this->legacyAbsolutePath($signaturePath);

        if (! File::isFile($legacyAbsolutePath)) {
            return null;
        }

        $newPath = self::FOLDER.'/'.Str::uuid().'.'.(File::extension($legacyAbsolutePath) ?: 'jpg');
        Storage::disk(self::DISK)->put($newPath, File::get($legacyAbsolutePath));

        return $newPath;
    }

    /** Removes an old public file once every employee using it has been moved, unless a team lead still uses it. */
    public function deleteLegacyFileIfUnused(string $signaturePath): void
    {
        if ($this->isLegacyPath($signaturePath) && ! $this->isUsedByOthers($signaturePath)) {
            File::delete($this->legacyAbsolutePath($signaturePath));
        }
    }

    private function isUsedByOthers(string $signaturePath): bool
    {
        return ChangeMeterLeadContractor::withTrashed()->where('signature_path', $signaturePath)->exists()
            || Employee::where('signature_path', $signaturePath)->exists();
    }

    private function legacyAbsolutePath(string $signaturePath): string
    {
        return rtrim($this->publicRootPath, '/\\').'/'.ltrim($signaturePath, '/');
    }
}
