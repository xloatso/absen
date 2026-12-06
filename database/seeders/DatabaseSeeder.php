<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'mentor@gmail.com'], 
        ['name' => 'Mentor DigitalRise', 'password' => 'digitalrise27', 'role' => 'mentor', 'phone' => '628889184648']);
    }
}