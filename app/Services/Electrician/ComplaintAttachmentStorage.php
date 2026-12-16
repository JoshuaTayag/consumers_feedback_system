<?php

namespace App\Services\Electrician;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Complaint PDFs live in private storage (storage/app/electrician-complaints) and are only
 * served through a route that needs an electrician permission. Older uploads were saved in
 * public/pdf/complaints; they are still found there until they are moved.
 */
class ComplaintAttachmentStorage
{
    public const DISK = 'local';

    public const FOLDER = 'electrician-complaints';

    public const LEGACY_FOLDER = 'pdf/complaints';

    private readonly string $publicRootPath;

    public function __construct(?string $publicRootPath = null)
    {
        $this->publicRootPath = $publicRootPath ?? public_path();
    }

    /** Saves the upload and returns the path to store on the complaint. */
    public function store(UploadedFile $attachment): string
    {
        return Storage::disk(self::DISK)->putFileAs(self::FOLDER, $attachment, Str::uuid().'.pdf');
    }

    public function delete(?string $filePath): void
    {
        if ($filePath === null || $filePath === '') {
            return;
        }

        if ($this->isLegacyPath($filePath)) {
            File::delete($this->legacyAbsolutePath($filePath));

            return;
        }

        Storage::disk(self::DISK)->delete($filePath);
    }

    /** Full path of the file on disk, or null when it no longer exists. */
    public function absolutePath(?string $filePath): ?string
    {
        if ($filePath === null || $filePath === '') {
            return null;
        }

        if ($this->isLegacyPath($filePath)) {
            $legacyAbsolutePath = $this->legacyAbsolutePath($filePath);

            return File::exists($legacyAbsolutePath) ? $legacyAbsolutePath : null;
        }

        return Storage::disk(self::DISK)->exists($filePath) ? Storage::disk(self::DISK)->path($filePath) : null;
    }

    public function isLegacyPath(string $filePath): bool
    {
        return Str::startsWith(ltrim($filePath, '/'), self::LEGACY_FOLDER.'/');
    }

    /**
     * Moves an old public file into private storage. Returns the new path, or null when the
     * old file is missing.
     */
    public function moveLegacyFile(string $filePath): ?string
    {
        $legacyAbsolutePath = $this->legacyAbsolutePath($filePath);

        if (! File::exists($legacyAbsolutePath)) {
            return null;
        }

        $newPath = self::FOLDER.'/'.basename($legacyAbsolutePath);

        if (Storage::disk(self::DISK)->exists($newPath)) {
            $newPath = self::FOLDER.'/'.Str::uuid().'.pdf';
        }

        Storage::disk(self::DISK)->put($newPath, File::get($legacyAbsolutePath));
        File::delete($legacyAbsolutePath);

        return $newPath;
    }

    private function legacyAbsolutePath(string $filePath): string
    {
        return rtrim($this->publicRootPath, '/\\').'/'.ltrim($filePath, '/');
    }
}
