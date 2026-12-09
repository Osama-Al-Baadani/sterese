<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction() && empty(env('ADMIN_DEFAULT_PASSWORD'))) {
            $this->command?->warn('AdminUserSeeder skipped in production: set ADMIN_DEFAULT_PASSWORD in .env.');
            return;
        }

        \App\Models\User::firstOrCreate(
            ['email' => env('ADMIN_DEFAULT_EMAIL', 'admin@storeseco.com')],
            [
                'name'     => 'Admin',
                'password' => bcrypt(env('ADMIN_DEFAULT_PASSWORD', 'admin123')),
            ]
        );
    }
}
