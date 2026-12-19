<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $places = DB::table('places')->get()->keyBy('name');

        $belvedere   = $places['Le Belvédère Rooftop'] ?? null;
        $nuitBlanche = $places['Club Nuit Blanche']    ?? null;
        $jazz        = $places['Jazz Corner Lounge']   ?? null;

        $events = [
            [
                'id'               => Str::uuid(),
                'place_id'         => $belvedere?->id,
                'title'            => 'Sunset Rooftop DJ Set',
                'description'      => 'Soirée électronique au coucher du soleil avec vue panoramique.',
                'type'             => 'techno',
                'start_at'         => now()->addDays(7)->setTime(20, 0),
                'end_at'           => now()->addDays(7)->setTime(2, 0)->addDay(),
                'price'            => 25.00,
                'is_free'          => false,
                'capacity'         => 200,
                'is_published'     => true,
                'views_count'      => 142,
                'interested_count' => 38,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
            [
                'id'               => Str::uuid(),
                'place_id'         => $belvedere?->id,
                'title'            => 'Cocktail Party — Open Bar',
                'description'      => 'Soirée cocktails avec open bar de 19h à 23h.',
                'type'             => 'cocktail',
                'start_at'         => now()->addDays(14)->setTime(19, 0),
                'end_at'           => now()->addDays(14)->setTime(23, 0),
                'price'            => 0,
                'is_free'          => true,
                'capacity'         => 100,
                'is_published'     => true,
                'views_count'      => 87,
                'interested_count' => 22,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
            [
                'id'               => Str::uuid(),
                'place_id'         => $nuitBlanche?->id,
                'title'            => 'Hip-Hop Night — Spécial Classiques',
                'description'      => 'Un voyage dans les classiques du hip-hop des années 90 et 2000.',
                'type'             => 'hip_hop',
                'start_at'         => now()->addDays(3)->setTime(22, 0),
                'end_at'           => now()->addDays(4)->setTime(5, 0),
                'price'            => 15.00,
                'is_free'          => false,
                'capacity'         => 500,
                'is_published'     => true,
                'views_count'      => 310,
                'interested_count' => 95,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
            [
                'id'               => Str::uuid(),
                'place_id'         => $nuitBlanche?->id,
                'title'            => 'Soirée Afrobeat',
                'description'      => 'Les meilleurs sons afrobeat, afropop et amapiano.',
                'type'             => 'soiree',
                'start_at'         => now()->addDays(10)->setTime(23, 0),
                'end_at'           => null,
                'price'            => 20.00,
                'is_free'          => false,
                'capacity'         => null,
                'is_published'     => false, // brouillon
                'views_count'      => 0,
                'interested_count' => 0,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
            [
                'id'               => Str::uuid(),
                'place_id'         => $jazz?->id,
                'title'            => 'Jazz Live — Quartet Improvisation',
                'description'      => 'Concert jazz acoustique avec quartet local en improvisation libre.',
                'type'             => 'jazz',
                'start_at'         => now()->addDays(5)->setTime(21, 0),
                'end_at'           => now()->addDays(5)->setTime(23, 30),
                'price'            => 0,
                'is_free'          => true,
                'capacity'         => 60,
                'is_published'     => true,
                'views_count'      => 54,
                'interested_count' => 18,
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
        ];

        foreach ($events as $event) {
            if ($event['place_id']) {
                DB::table('events')->insertOrIgnore($event);
            }
        }
    }
}
