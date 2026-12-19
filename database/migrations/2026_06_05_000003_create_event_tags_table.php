<?php

/*
 * Table : event_tags
 * Tags libres associés à un événement (ex : "rooftop", "open-bar", "dress-code").
 * Relation many-to-one avec events (un événement peut avoir plusieurs tags).
 * Utilise un bigint autoincrement car les tags n'ont pas besoin d'UUID public.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_tags', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignUuid('event_id')->constrained('events')->onDelete('cascade');
            $table->string('tag');

            $table->index('event_id');
            $table->index('tag');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_tags');
    }
};
