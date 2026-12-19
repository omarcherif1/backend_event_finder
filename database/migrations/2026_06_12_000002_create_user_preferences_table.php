<?php

/*
 * Table : user_preferences
 * Préférences personnalisées de chaque utilisateur :
 * types d'événements favoris, rayon de recherche par défaut, mode de transport.
 * Relation 1-1 avec users (un user = une ligne de prefs, créée à la demande).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained('users')->onDelete('cascade');
            $table->json('favorite_event_types')->nullable(); // ex : ["techno","jazz"]
            $table->integer('default_search_radius')->default(5); // km
            $table->enum('default_transport_mode', ['walking', 'cycling', 'driving', 'transit'])
                ->default('walking');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
    }
};
