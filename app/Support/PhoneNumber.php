<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class PhoneNumber
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }
        $phone = preg_replace('/[\s()+-]+/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }
        if (! preg_match('/^628[0-9]{7,12}$/', $phone)) {
            throw ValidationException::withMessages(['phone' => 'Gunakan nomor WhatsApp Indonesia yang valid, diawali 08 atau +628.']);
        }

        return $phone;
    }
}
