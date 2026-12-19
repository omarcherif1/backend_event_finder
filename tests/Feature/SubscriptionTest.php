<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Places\Models\Place;
use App\Modules\Subscriptions\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Abonnement à un lieu
    // -------------------------------------------------------------------------

    public function test_user_can_subscribe_to_place(): void
    {
        $user  = User::factory()->create();
        $place = Place::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/subscriptions/place/{$place->id}");

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('subscriptions', [
            'user_id'           => $user->id,
            'subscribable_type' => 'place',
            'subscribable_id'   => $place->id,
        ]);
    }

    public function test_user_cannot_subscribe_twice_to_same_place(): void
    {
        $user  = User::factory()->create();
        $place = Place::factory()->create();
        Sanctum::actingAs($user);

        // Deux appels successifs
        $this->postJson("/api/v1/subscriptions/place/{$place->id}");
        $this->postJson("/api/v1/subscriptions/place/{$place->id}");

        // updateOrCreate → 1 seul enregistrement
        $this->assertDatabaseCount('subscriptions', 1);
    }

    public function test_subscribe_updates_notification_preferences(): void
    {
        $user  = User::factory()->create();
        $place = Place::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/subscriptions/place/{$place->id}", [
            'notify_new_event' => true,
            'notify_reminder'  => false,
            'notify_proximity' => true,
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id'           => $user->id,
            'subscribable_id'   => $place->id,
            'notify_reminder'   => false,
            'notify_proximity'  => true,
        ]);
    }

    public function test_user_can_unsubscribe_from_place(): void
    {
        $user  = User::factory()->create();
        $place = Place::factory()->create();

        // Créer l'abonnement directement en base
        Subscription::create([
            'user_id'           => $user->id,
            'subscribable_type' => 'place',
            'subscribable_id'   => $place->id,
        ]);

        Sanctum::actingAs($user);
        $response = $this->deleteJson("/api/v1/subscriptions/place/{$place->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('subscriptions', [
            'user_id'         => $user->id,
            'subscribable_id' => $place->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // Abonnement à un type d'événement
    // -------------------------------------------------------------------------

    public function test_user_can_subscribe_to_event_type(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/subscriptions/type/techno');

        $response->assertOk();
        $this->assertDatabaseHas('subscriptions', [
            'user_id'           => $user->id,
            'subscribable_type' => 'event_type',
            'subscribable_id'   => 'techno',
        ]);
    }

    public function test_subscribing_to_invalid_event_type_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/subscriptions/type/invalid-type')
            ->assertStatus(422);
    }

    public function test_user_can_unsubscribe_from_event_type(): void
    {
        $user = User::factory()->create();

        Subscription::create([
            'user_id'           => $user->id,
            'subscribable_type' => 'event_type',
            'subscribable_id'   => 'jazz',
        ]);

        Sanctum::actingAs($user);
        $this->deleteJson('/api/v1/subscriptions/type/jazz')->assertOk();

        $this->assertDatabaseMissing('subscriptions', [
            'user_id'         => $user->id,
            'subscribable_id' => 'jazz',
        ]);
    }

    // -------------------------------------------------------------------------
    // Liste des abonnements
    // -------------------------------------------------------------------------

    public function test_user_can_list_own_subscriptions(): void
    {
        $user  = User::factory()->create();
        $place = Place::factory()->create();

        Subscription::create([
            'user_id'           => $user->id,
            'subscribable_type' => 'place',
            'subscribable_id'   => $place->id,
        ]);

        Subscription::create([
            'user_id'           => $user->id,
            'subscribable_type' => 'event_type',
            'subscribable_id'   => 'techno',
        ]);

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/v1/subscriptions');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => ['places', 'event_types'],
            ]);

        $this->assertCount(1, $response->json('data.event_types'));
    }

    // -------------------------------------------------------------------------
    // Authentification requise
    // -------------------------------------------------------------------------

    public function test_guest_cannot_access_subscriptions(): void
    {
        $place = Place::factory()->create();

        $this->postJson("/api/v1/subscriptions/place/{$place->id}")->assertStatus(401);
        $this->getJson('/api/v1/subscriptions')->assertStatus(401);
    }
}
