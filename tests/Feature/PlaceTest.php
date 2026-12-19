<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Places\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlaceTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Liste
    // -------------------------------------------------------------------------

    public function test_anyone_can_list_places(): void
    {
        Place::factory()->count(3)->create();

        // Centré sur Paris (coordonnées compatibles avec PlaceFactory)
        $response = $this->getJson('/api/v1/places?lat=48.8566&lng=2.3522&radius=50');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data']);
    }

    public function test_place_list_filters_by_type(): void
    {
        Place::factory()->create(['type' => 'bar']);
        Place::factory()->create(['type' => 'club']);

        $response = $this->getJson('/api/v1/places?lat=48.8566&lng=2.3522&radius=50&type=bar');

        $response->assertOk();
        // Tous les lieux retournés doivent être de type 'bar'
        $places = collect($response->json('data.data'));
        $this->assertTrue($places->every(fn ($p) => $p['type'] === 'bar'));
    }

    // -------------------------------------------------------------------------
    // Détail
    // -------------------------------------------------------------------------

    public function test_anyone_can_view_place_detail(): void
    {
        $place = Place::factory()->create();

        $response = $this->getJson("/api/v1/places/{$place->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $place->id)
            ->assertJsonPath('data.name', $place->name);
    }

    public function test_show_returns_404_for_unknown_place(): void
    {
        $this->getJson('/api/v1/places/00000000-0000-0000-0000-000000000000')
            ->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // Création
    // -------------------------------------------------------------------------

    public function test_organizer_can_create_place(): void
    {
        $organizer = User::factory()->organizer()->create();
        Sanctum::actingAs($organizer);

        $response = $this->postJson('/api/v1/places', [
            'name'    => 'Le Rooftop Test',
            'type'    => 'rooftop',
            'address' => '1 Rue de Rivoli',
            'city'    => 'Paris',
            'lat'     => 48.8600,
            'lng'     => 2.3400,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Le Rooftop Test');

        $this->assertDatabaseHas('places', [
            'name'    => 'Le Rooftop Test',
            'user_id' => $organizer->id,
        ]);
    }

    public function test_user_cannot_create_place(): void
    {
        $user = User::factory()->user()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/places', [
            'name'    => 'Fake Place',
            'type'    => 'bar',
            'address' => '1 Rue Test',
            'city'    => 'Paris',
            'lat'     => 48.8566,
            'lng'     => 2.3522,
        ]);

        $response->assertStatus(403);
    }

    public function test_guest_cannot_create_place(): void
    {
        $this->postJson('/api/v1/places', [
            'name' => 'Fake Place',
            'type' => 'bar',
        ])->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // Mise à jour
    // -------------------------------------------------------------------------

    public function test_organizer_can_update_own_place(): void
    {
        $organizer = User::factory()->organizer()->create();
        $place     = Place::factory()->for($organizer, 'user')->create();
        Sanctum::actingAs($organizer);

        $response = $this->putJson("/api/v1/places/{$place->id}", [
            'name' => 'Nouveau Nom',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Nouveau Nom');

        $this->assertDatabaseHas('places', [
            'id'   => $place->id,
            'name' => 'Nouveau Nom',
        ]);
    }

    public function test_organizer_cannot_update_other_place(): void
    {
        $owner   = User::factory()->organizer()->create();
        $other   = User::factory()->organizer()->create();
        $place   = Place::factory()->for($owner, 'user')->create();
        Sanctum::actingAs($other);

        $response = $this->putJson("/api/v1/places/{$place->id}", [
            'name' => 'Pirated Name',
        ]);

        $response->assertStatus(403);
    }

    // -------------------------------------------------------------------------
    // Suppression
    // -------------------------------------------------------------------------

    public function test_organizer_can_delete_own_place(): void
    {
        $organizer = User::factory()->organizer()->create();
        $place     = Place::factory()->for($organizer, 'user')->create();
        Sanctum::actingAs($organizer);

        $this->deleteJson("/api/v1/places/{$place->id}")->assertOk();
        $this->assertDatabaseMissing('places', ['id' => $place->id]);
    }

    // -------------------------------------------------------------------------
    // Mes lieux
    // -------------------------------------------------------------------------

    public function test_organizer_can_list_own_places(): void
    {
        $organizer = User::factory()->organizer()->create();
        Place::factory()->for($organizer, 'user')->count(2)->create();
        Place::factory()->count(1)->create(); // autre organisateur
        Sanctum::actingAs($organizer);

        $response = $this->getJson('/api/v1/my/places');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    // -------------------------------------------------------------------------
    // Lieu inactif (correction A4)
    // -------------------------------------------------------------------------

    public function test_inactive_place_returns_404_for_guest(): void
    {
        $place = Place::factory()->inactive()->create();

        $this->getJson("/api/v1/places/{$place->id}")
            ->assertStatus(404);
    }

    public function test_owner_can_view_own_inactive_place(): void
    {
        $organizer = User::factory()->organizer()->create();
        $place     = Place::factory()->for($organizer, 'user')->inactive()->create();
        Sanctum::actingAs($organizer);

        $this->getJson("/api/v1/places/{$place->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $place->id);
    }

    // -------------------------------------------------------------------------
    // Filtre is_verified (correction C1)
    // -------------------------------------------------------------------------

    public function test_is_verified_filter_returns_only_verified_places(): void
    {
        Place::factory()->verified()->create(['city' => 'Tunis']);
        Place::factory()->create(['city' => 'Tunis']); // non vérifié

        $response = $this->getJson('/api/v1/places?is_verified=1');

        $response->assertOk();
        $places = collect($response->json('data.data'));
        $this->assertNotEmpty($places);
        $this->assertTrue($places->every(fn ($p) => $p['is_verified'] === true));
    }

    public function test_is_verified_false_returns_unverified_places(): void
    {
        Place::factory()->verified()->create(['city' => 'Tunis']);
        Place::factory()->create(['city' => 'Tunis']); // non vérifié

        $response = $this->getJson('/api/v1/places?is_verified=0');

        $response->assertOk();
        $places = collect($response->json('data.data'));
        $this->assertNotEmpty($places);
        $this->assertTrue($places->every(fn ($p) => $p['is_verified'] === false));
    }
}
