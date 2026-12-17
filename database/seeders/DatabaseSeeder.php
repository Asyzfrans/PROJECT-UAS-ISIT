<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        // Akun pengelola contoh untuk pengembangan lokal.
        User::updateOrCreate(
            ['email' => User::DEMO_EMAIL],
            ['name' => 'Model Manager', 'password' => Hash::make('sewa12345')]
        );

        $this->call(DemoMetadataSeeder::class);
    }
}
