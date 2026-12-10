<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('MENTOR_EMAIL');
        $password = env('MENTOR_PASSWORD');
        if (! $email || ! $password || strlen($password) < 12) {
            throw new \RuntimeException('Atur MENTOR_EMAIL dan MENTOR_PASSWORD (minimal 12 karakter) sebelum seeding.');
        }

        User::firstOrCreate(['email' => $email], [
            'name' => env('MENTOR_NAME', 'Mentor PKL'),
            'password' => $password,
            'role' => 'mentor',
            'phone' => env('MENTOR_PHONE'),
        ]);
    }
}
