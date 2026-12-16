<?php

namespace App\Services\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use Illuminate\Http\UploadedFile;
use Intervention\Image\Facades\Image;

/**
 * Saves MRF photos as resized JPGs under public/images/mrf_images (served directly by the web server).
 * Files are written before the database rows, so callers delete the new files again if saving fails,
 * and delete replaced files only after the database change is saved.
 */
class MaterialRequisitionFormImageStorage
{
    private const PUBLIC_FOLDER = 'images/mrf_images';

    private const MAX_WIDTH = 600;

    private const JPG_QUALITY = 80;

    public function __construct(private readonly ?string $publicRootPath = null)
    {
    }

    /**
     * @param  UploadedFile[]  $uploadedImages
     * @return string[] the saved paths, relative to the public folder
     */
    public function store(MaterialRequisitionForm $materialRequisitionForm, array $uploadedImages): array
    {
        $folder = $this->absolutePath(self::PUBLIC_FOLDER);

        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $savedPaths = [];

        try {
            foreach ($uploadedImages as $uploadedImage) {
                $resizedImage = Image::make($uploadedImage)
                    ->resize(self::MAX_WIDTH, null, fn ($constraint) => $constraint->aspectRatio())
                    ->encode('jpg', self::JPG_QUALITY);

                $imagePath = self::PUBLIC_FOLDER.'/'.$materialRequisitionForm->id.'_'.md5((string) $resizedImage).'.jpg';
                $resizedImage->save($this->absolutePath($imagePath));
                $savedPaths[] = $imagePath;
            }
        } catch (\Throwable $exception) {
            $this->delete($savedPaths);

            throw $exception;
        }

        return $savedPaths;
    }

    /** @param  iterable<string>  $imagePaths relative to the public folder */
    public function delete(iterable $imagePaths): void
    {
        foreach ($imagePaths as $imagePath) {
            $absolutePath = $this->absolutePath($imagePath);

            if (is_file($absolutePath)) {
                unlink($absolutePath);
            }
        }
    }

    private function absolutePath(string $relativePath): string
    {
        return rtrim($this->publicRootPath ?? public_path(), '/\\').'/'.ltrim($relativePath, '/');
    }
}
