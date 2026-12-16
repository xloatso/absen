<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class AttendancePhoto
{
    /**
     * Re-encode an uploaded photo as a clean JPEG. Decoding with GD proves the file is a real
     * image and re-encoding drops EXIF and any appended payload.
     */
    public function normalize(UploadedFile $file, Carbon $time, ?array $gps): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($image === false) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak dapat dibaca. Ambil ulang foto dengan kamera.']);
        }

        $photo = $this->stamp($image, $time, $gps);
        ob_start();
        imagejpeg($photo, null, 88);

        return ob_get_clean();
    }

    // Add a separate footer so the original camera frame stays entirely visible.
    private function stamp(\GdImage $image, Carbon $time, ?array $gps): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = $width / 640;
        $footer = (int) round(102 * $scale);
        $photo = imagecreatetruecolor($width, $height + $footer);
        imagecopy($photo, $image, 0, 0, 0, 0, $width, $height);
        imagefilledrectangle($photo, 0, $height, $width, $height + $footer, 0x102C25);
        imagefilledrectangle($photo, 0, $height, (int) round(6 * $scale), $height + $footer, 0x62D6A7);
        $font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans');
        $write = function (string $text, int $x, int $y, int $size, int $color, bool $bold = false) use ($photo, $height, $font, $scale) {
            imagettftext($photo, $size * $scale, 0, (int) round($x * $scale), $height + (int) round($y * $scale), $color, $font.($bold ? '-Bold.ttf' : '.ttf'), $text);
        };
        $write($time->format('H:i:s'), 24, 36, 24, 0xFFFFFF, true);
        $write('WIB', 200, 35, 12, 0xCCDED7, true);
        $write($time->locale('id')->translatedFormat('l, d F Y'), 280, 35, 14, 0xFFFFFF);
        $location = $gps
            ? sprintf('GPS   %.5F, %.5F    |    Akurasi %d m', $gps['latitude'], $gps['longitude'], ceil($gps['accuracy']))
            : 'Lokasi tidak tersedia';
        $write($location, 24, 64, 13, 0xD2EAE1);

        if ($gps) {
            $address = app(ReverseGeocoder::class)->address((float) $gps['latitude'], (float) $gps['longitude']);
            $addressText = $this->fitText(
                $address !== null ? 'Alamat   '.$address : 'Alamat tidak tersedia',
                $font.'.ttf',
                11 * $scale,
                $width - (int) round(48 * $scale)
            );
            $write($addressText, 24, 89, 11, 0xCCDED7);
        }

        return $photo;
    }

    private function fitText(string $text, string $fontFile, float $fontSize, int $maxWidth): string
    {
        $fits = static function (string $candidate) use ($fontFile, $fontSize, $maxWidth): bool {
            $box = imagettfbbox($fontSize, 0, $fontFile, $candidate);

            return $box !== false && ($box[2] - $box[0]) <= $maxWidth;
        };

        if ($fits($text)) {
            return $text;
        }

        $length = mb_strlen($text);
        $low = 0;
        $high = $length;

        while ($low < $high) {
            $mid = intdiv($low + $high + 1, 2);
            $candidate = rtrim(mb_substr($text, 0, $mid)).'...';
            if ($fits($candidate)) {
                $low = $mid;
            } else {
                $high = $mid - 1;
            }
        }

        return $low > 0 ? rtrim(mb_substr($text, 0, $low)).'...' : '...';
    }
}
