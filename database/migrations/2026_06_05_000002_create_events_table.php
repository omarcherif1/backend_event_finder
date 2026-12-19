<?php

/*
 * Table : events
 * Représente les événements organisés dans un lieu (place).
 * Un événement peut être gratuit (is_free) ou payant (price).
 * is_published contrôle la visibilité publique de l'événement.
 * views_count et interested_count sont des compteurs dénormalisés mis à jour via Jobs.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('place_id')->constrained('places')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('type', ['techno', 'jazz', 'hip_hop', 'live', 'cocktail', 'soiree', 'concert', 'autre']);
            $table->text('cover')->nullable();             // base64
            $table->timestamp('start_at');
            $table->timestamp('end_at')->nullable();
            $table->decimal('price', 8, 2)->default(0);
            $table->boolean('is_free')->default(false);
            $table->integer('capacity')->nullable();       // null = illimité
            $table->boolean('is_published')->default(false);
            $table->integer('views_count')->default(0);
            $table->integer('interested_count')->default(0);
            $table->timestamps();

            $table->index('place_id');
            $table->index('type');
            $table->index('start_at');
            $table->index('is_published');
            $table->index('is_free');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
