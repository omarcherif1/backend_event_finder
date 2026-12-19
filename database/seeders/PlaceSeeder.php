<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlaceSeeder extends Seeder
{
    public function run(): void
    {
        $organizer = User::where('email', 'organizer@eventfinder.com')->first();

        $places = [
            [
                'id'          => Str::uuid(),
                'user_id'     => $organizer->id,
                'name'        => 'Le Belvédère Rooftop',
                'type'        => 'rooftop',
                'description' => 'Bar panoramique au sommet de la ville avec vue sur la médina.',
                'address'     => '12 Rue de la République',
                'city'        => 'Tunis',
                'lat'         => 36.8190,
                'lng'         => 10.1658,
                'is_active'   => true,
                'is_verified' => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'id'          => Str::uuid(),
                'user_id'     => $organizer->id,
                'name'        => 'Club Nuit Blanche',
                'type'        => 'boite_de_nuit',
                'description' => 'Club branché avec DJ résidents et soirées thématiques chaque week-end.',
                'address'     => '45 Avenue Habib Bourguiba',
                'city'        => 'Sousse',
                'lat'         => 35.8288,
                'lng'         => 10.6360,
                'is_active'   => true,
                'is_verified' => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'id'          => Str::uuid(),
                'user_id'     => $organizer->id,
                'name'        => 'Jazz Corner Lounge',
                'type'        => 'lounge',
                'description' => 'Lounge intimiste dédié au jazz live et aux cocktails artisanaux.',
                'address'     => '8 Rue Ibn Khaldoun',
                'city'        => 'Sfax',
                'lat'         => 34.7406,
                'lng'         => 10.7603,
                'is_active'   => true,
                'is_verified' => false,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ];

        foreach ($places as $place) {
            DB::table('places')->insertOrIgnore($place);
        }
    }
}
