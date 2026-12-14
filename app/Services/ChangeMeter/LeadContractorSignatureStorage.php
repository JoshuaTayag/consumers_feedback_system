<?php

namespace App\Services\ChangeMeter;

use Illuminate\Http\UploadedFile;
use Intervention\Image\Facades\Image;

/**
 * Stores team lead signatures as resized JPGs in public/images/signatures.
 */
class LeadContractorSignatureStorage
{
    private const SIGNATURE_FOLDER = 'images/signatures';

    private const MAX_WIDTH_IN_PIXELS = 600;

    /**
     * @return string the stored file's path relative to public/
     */
    public function store(UploadedFile $signatureUpload): string
    {
        $resizedSignature = Image::make($signatureUpload)
            ->resize(self::MAX_WIDTH_IN_PIXELS, null, fn ($constraint) => $constraint->aspectRatio())
            ->encode('jpg', 80);

        $signaturePath = self::SIGNATURE_FOLDER.'/'.md5($resizedSignature->__toString()).'.jpg';

        if (! is_dir(public_path(self::SIGNATURE_FOLDER))) {
            mkdir(public_path(self::SIGNATURE_FOLDER), 0755, true);
        }

        $resizedSignature->save(public_path($signaturePath));

        return $signaturePath;
    }

    public function delete(?string $signaturePath): void
    {
        if ($signaturePath === null || $signaturePath === '') {
            return;
        }

        $absolutePath = public_path($signaturePath);
        $isInsideSignatureFolder = str_starts_with(realpath($absolutePath) ?: '', realpath(public_path(self::SIGNATURE_FOLDER)) ?: "\0");

        if ($isInsideSignatureFolder && is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }
}
