<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Places\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Accès refusé aux non-admins
    // -------------------------------------------------------------------------

    public function test_guest_cannot_access_admin_routes(): void
    {
        $this->getJson('/api/v1/admin/places/pending')->assertStatus(401);
        $this->getJson('/api/v1/admin/users')->assertStatus(401);
    }

    public function test_regular_user_cannot_access_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/admin/places/pending')->assertStatus(403);
        $this->getJson('/api/v1/admin/users')->assertStatus(403);
    }

    public function test_organizer_cannot_access_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->organizer()->create());

        $this->getJson('/api/v1/admin/places/pending')->assertStatus(403);
    }

    // -------------------------------------------------------------------------
    // Lieux en attente de vérification
    // -------------------------------------------------------------------------

    public function test_admin_can_list_pending_places(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        Place::factory()->count(2)->create(['is_verified' => false]);   // en attente
        Place::factory()->verified()->create();                          // déjà vérifié

        $response = $this->getJson('/api/v1/admin/places/pending');

        $response->assertOk()
            ->assertJsonPath('success', true);

        $places = collect($response->json('data.data'));
        $this->assertCount(2, $places);
        $this->assertTrue($places->every(fn ($p) => $p['is_verified'] === false));
    }

    // -------------------------------------------------------------------------
    // Vérification d'un lieu
    // -------------------------------------------------------------------------

    public function test_admin_can_verify_place(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $place = Place::factory()->create(['is_verified' => false]);

        $this->postJson("/api/v1/admin/places/{$place->id}/verify")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('places', ['id' => $place->id, 'is_verified' => true]);
    }

    public function test_admin_can_unverify_place(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $place = Place::factory()->verified()->create();

        $this->postJson("/api/v1/admin/places/{$place->id}/unverify")
            ->assertOk();

        $this->assertDatabaseHas('places', ['id' => $place->id, 'is_verified' => false]);
    }

    public function test_verify_returns_404_for_unknown_place(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/admin/places/00000000-0000-0000-0000-000000000000/verify')
            ->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // Gestion des utilisateurs
    // -------------------------------------------------------------------------

    public function test_admin_can_list_users(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        User::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/admin/users');

        $response->assertOk();
        // Au moins les 3 + l'admin lui-même
        $this->assertGreaterThanOrEqual(4, $response->json('data.total'));
    }

    public function test_admin_can_filter_users_by_role(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        User::factory()->organizer()->count(2)->create();
        User::factory()->count(3)->create(); // users

        $response = $this->getJson('/api/v1/admin/users?role=organizer');

        $response->assertOk();
        $users = collect($response->json('data.data'));
        $this->assertTrue($users->every(fn ($u) => $u['role'] === 'organizer'));
    }

    // -------------------------------------------------------------------------
    // Activation / Désactivation (corrections A2)
    // -------------------------------------------------------------------------

    public function test_admin_can_deactivate_user(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create(['is_active' => true]);

        $response = $this->patchJson("/api/v1/admin/users/{$user->id}/toggle-status");

        $response->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
    }

    public function test_admin_can_reactivate_user(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $user = User::factory()->create(['is_active' => false]);

        $response = $this->patchJson("/api/v1/admin/users/{$user->id}/toggle-status");

        $response->assertOk()
            ->assertJsonPath('data.is_active', true);
    }

    public function test_deactivation_revokes_user_tokens(): void
    {
        $admin = User::factory()->admin()->create();
        $user  = User::factory()->create(['is_active' => true]);

        // L'utilisateur a un token actif
        $user->createToken('auth_token');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/admin/users/{$user->id}/toggle-status");

        // Après désactivation, le token doit être supprimé
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_cannot_toggle_own_admin_account(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $response = $this->patchJson("/api/v1/admin/users/{$admin->id}/toggle-status");

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
