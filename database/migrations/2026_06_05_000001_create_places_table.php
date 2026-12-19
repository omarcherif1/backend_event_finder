<?php

/*
 * Table : places
 * Représente les établissements (bars, clubs, restaurants, etc.) rattachés à un organisateur.
 * Les colonnes lat/lng stockent la position géographique en degrés décimaux (WGS 84).
 * Un index composite [lat, lng] est ajouté pour les requêtes de proximité.
 * Pour des requêtes PostGIS avancées (ST_DWithin, ST_Distance), envisager l'ajout
 * d'une colonne geometry(Point,4326) générée depuis lat/lng.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('places', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->onDelete('cascade');
            $table->string('name');
            $table->enum('type', ['bar', 'lounge', 'restaurant', 'boite_de_nuit', 'club', 'rooftop', 'autre']);
            $table->text('description')->nullable();
            $table->string('address');
            $table->string('city');
            $table->decimal('lat', 10, 7);   // latitude  WGS 84, ex : 36.8065000
            $table->decimal('lng', 10, 7);   // longitude WGS 84, ex : 10.1815500
            $table->text('logo')->nullable(); // base64
            $table->text('cover')->nullable(); // base64
            $table->boolean('is_active')->default(true);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();

            $table->index('user_id');
            $table->index('type');
            $table->index('city');
            $table->index('is_active');
            $table->index('is_verified');
            $table->index(['lat', 'lng'], 'places_lat_lng_index'); // index composite pour requêtes de proximité
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('places');
    }
};
