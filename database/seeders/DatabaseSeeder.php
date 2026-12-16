<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@scriptiva.co.id'],
            ['name' => 'Admin Scriptiva', 'password' => 'ganti-password-ini'],
        );

        $this->call(ContentSeeder::class);
    }
}
