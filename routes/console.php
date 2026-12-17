<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sewa:provision-admin', function () {
    $email = strtolower(trim((string) config('sewa.admin.email')));
    $password = (string) config('sewa.admin.password');

    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $email === User::DEMO_EMAIL) {
        $this->error('Set SEWA_ADMIN_EMAIL to a valid email other than the local demo account.');

        return 1;
    }

    if (strlen($password) < 12 || strlen($password) > 72 || trim($password) === '') {
        $this->error('Set SEWA_ADMIN_PASSWORD to a unique password between 12 and 72 bytes.');

        return 1;
    }

    $user = User::firstOrCreate(
        ['email' => $email],
        ['name' => 'Model Manager', 'password' => Hash::make($password)],
    );

    $this->info($user->wasRecentlyCreated ? 'SEWA admin created.' : 'SEWA admin already exists.');

    return 0;
})->purpose('Create a SEWA admin from the deployment variables');
