<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminSeeder::class, // 1. Utilisateurs admin + organizer
            PlaceSeeder::class, // 2. 3 lieux (dépend de AdminSeeder)
            EventSeeder::class, // 3. 5 événements (dépend de PlaceSeeder)
        ]);
    }
}
