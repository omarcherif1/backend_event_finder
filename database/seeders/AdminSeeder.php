<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@eventfinder.com'],
            [
                'name'              => 'Admin EventFinder',
                'password'          => Hash::make('password'),
                'role'              => 'admin',
                'email_verified_at' => now(),
            ]
        );

        User::firstOrCreate(
            ['email' => 'organizer@eventfinder.com'],
            [
                'name'              => 'Organisateur Test',
                'password'          => Hash::make('password'),
                'role'              => 'organizer',
                'email_verified_at' => now(),
            ]
        );
    }
}
