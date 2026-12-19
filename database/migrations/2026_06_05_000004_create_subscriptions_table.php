<?php

/*
 * Table : subscriptions
 * Gère les abonnements d'un utilisateur à un lieu ou à un type d'événement.
 * subscribable_type : 'place' | 'event_type'
 * subscribable_id   : UUID du lieu (si place) OU libellé du type ('techno', 'jazz'...)
 * La contrainte unique (user_id, subscribable_type, subscribable_id) empêche les doublons.
 * Les colonnes notify_* permettent à l'utilisateur de choisir quels types de notifications recevoir.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->onDelete('cascade');
            $table->string('subscribable_type'); // 'place' | 'event_type'
            $table->string('subscribable_id');   // uuid du lieu OU type d'event ('techno', 'jazz'...)
            $table->boolean('notify_new_event')->default(true);
            $table->boolean('notify_reminder')->default(true);
            $table->boolean('notify_proximity')->default(false);
            $table->timestamps();

            $table->index('user_id');
            $table->index('subscribable_type');
            $table->index('subscribable_id');

            // Un utilisateur ne peut s'abonner qu'une seule fois à la même entité
            $table->unique(
                ['user_id', 'subscribable_type', 'subscribable_id'],
                'subscriptions_user_subscribable_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
