<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class AttendancePhoto
{
    /**
     * Re-encode an uploaded photo as a clean JPEG. Decoding with GD proves the file is a real
     * image and re-encoding drops EXIF and any appended payload.
     */
    public function normalize(UploadedFile $file): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak dapat dibaca. Ambil ulang foto dengan kamera.']);
        }

        ob_start();
        imagejpeg($image, null, 80);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);

        return $jpeg;
    }
}
