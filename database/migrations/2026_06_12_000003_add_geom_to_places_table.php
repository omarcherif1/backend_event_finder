<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE places ADD COLUMN geom geography(Point, 4326)");

        DB::statement("CREATE INDEX places_geom_idx ON places USING GIST (geom)");

        // Backfill depuis lat/lng existants
        // ST_MakePoint(lng, lat) : PostGIS attend longitude en premier (convention x,y)
        DB::statement("
            UPDATE places
            SET geom = ST_SetSRID(ST_MakePoint(lng, lat), 4326)::geography
            WHERE lat IS NOT NULL AND lng IS NOT NULL
        ");
    }

    public function down(): void
    {
        DB::statement("DROP INDEX IF EXISTS places_geom_idx");
        DB::statement("ALTER TABLE places DROP COLUMN IF EXISTS geom");
    }
};
