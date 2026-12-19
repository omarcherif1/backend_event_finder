<?php

/*
 * Table : users
 * Stocke les comptes utilisateurs de la plateforme EventFinder.
 * Supporte l'authentification classique (email/password) et OAuth (Google, Apple).
 * La clé primaire est un UUID pour éviter les IDs séquentiels exposés en API.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();           // nullable : OAuth ne fournit pas de mot de passe
            $table->enum('role', ['user', 'organizer', 'admin'])->default('user');
            $table->text('avatar')->nullable();               // stocké en base64
            $table->string('fcm_token')->nullable();          // token Firebase Cloud Messaging
            $table->string('provider')->nullable();           // 'google' | 'apple' | null
            $table->string('provider_id')->nullable();        // identifiant unique côté OAuth provider
            $table->rememberToken();
            $table->timestamps();

            $table->index('role');
            $table->index('provider_id');
            // email est déjà indexé via unique()
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->uuid('user_id')->nullable()->index(); // uuid pour correspondre à users.id
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
