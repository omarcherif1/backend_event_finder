<?php

/*
 * Ajoute deux colonnes à la table users :
 *  - city      : ville de l'utilisateur (optionnelle, pour les organisateurs)
 *  - is_active : permet aux admins de désactiver un compte sans le supprimer
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('city')->nullable()->after('provider_id');
            $table->boolean('is_active')->default(true)->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['city', 'is_active']);
        });
    }
};
