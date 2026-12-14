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
    public function normalize(UploadedFile $file, ?string $stamp = null): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak dapat dibaca. Ambil ulang foto dengan kamera.']);
        }

        if ($stamp !== null && $stamp !== '') {
            $this->stamp($image, $stamp);
        }

        ob_start();
        imagejpeg($image, null, 80);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);

        return $jpeg;
    }

    /**
     * Burn a server-side timestamp into the bottom-left corner on a dark strip, so the time
     * cannot be altered by the client.
     */
    private function stamp(\GdImage $image, string $text): void
    {
        $font = 5;
        $pad = 6;
        $width = imagesx($image);
        $height = imagesy($image);
        $textWidth = imagefontwidth($font) * strlen($text);
        $textHeight = imagefontheight($font);

        $barTop = $height - $textHeight - ($pad * 2);
        $barRight = min($width, $textWidth + ($pad * 2));

        imagealphablending($image, true);
        imagefilledrectangle($image, 0, $barTop, $barRight, $height, imagecolorallocatealpha($image, 0, 0, 0, 40));
        imagestring($image, $font, $pad, $barTop + $pad, $text, imagecolorallocate($image, 255, 255, 255));
    }
}
