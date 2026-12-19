<?php

/*
 * Table : notifications (custom — distincte de la table Laravel database-notifications)
 * Historique des notifications push envoyées via Firebase Cloud Messaging.
 * type    : 'new_event' | 'reminder' | 'proximity' | 'system'
 * data    : JSON de payload additionnel (event_id, place_id, deep-link, etc.)
 * read_at : null = non lue, timestamp = lue
 * sent_at : null = en attente/échouée, timestamp = envoyée avec succès via FCM
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->onDelete('cascade');
            $table->string('type');           // 'new_event' | 'reminder' | 'proximity' | 'system'
            $table->string('title');
            $table->text('body');
            $table->json('data')->nullable(); // payload additionnel (event_id, place_id...)
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('type');
            $table->index('read_at');
            $table->index('sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
