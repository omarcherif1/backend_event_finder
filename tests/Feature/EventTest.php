<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Events\Models\Event;
use App\Modules\Places\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Liste
    // -------------------------------------------------------------------------

    public function test_anyone_can_list_events(): void
    {
        Event::factory()->count(3)->create();

        $response = $this->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data']);
    }

    public function test_only_published_events_appear_in_list(): void
    {
        Event::factory()->count(2)->create(['is_published' => true]);
        Event::factory()->draft()->create();

        $response  = $this->getJson('/api/v1/events');
        $items     = $response->json('data.data');

        $this->assertCount(2, $items);
        $this->assertTrue(collect($items)->every(fn ($e) => $e['is_published'] === true));
    }

    public function test_events_can_be_filtered_by_type(): void
    {
        $place = Place::factory()->create();
        Event::factory()->ofType('techno')->create(['place_id' => $place->id]);
        Event::factory()->ofType('jazz')->create(['place_id' => $place->id]);

        $response = $this->getJson('/api/v1/events?type=techno');

        $response->assertOk();
        $items = collect($response->json('data.data'));
        $this->assertNotEmpty($items);
        $this->assertTrue($items->every(fn ($e) => $e['type'] === 'techno'));
    }

    public function test_events_can_be_filtered_by_date(): void
    {
        $place = Place::factory()->create();
        // Un événement aujourd'hui
        Event::factory()->today()->create(['place_id' => $place->id]);
        // Un événement dans 15 jours
        Event::factory()->create(['place_id' => $place->id]);

        $response = $this->getJson('/api/v1/events?date=today');

        $response->assertOk();
        $items = collect($response->json('data.data'));
        $this->assertCount(1, $items);
    }

    public function test_events_can_be_filtered_by_is_free(): void
    {
        $place = Place::factory()->create();
        Event::factory()->free()->create(['place_id' => $place->id]);
        Event::factory()->create(['place_id' => $place->id, 'is_free' => false, 'price' => 20]);

        $response = $this->getJson('/api/v1/events?is_free=1');

        $response->assertOk();
        $items = collect($response->json('data.data'));
        $this->assertTrue($items->every(fn ($e) => $e['is_free'] === true));
    }

    // -------------------------------------------------------------------------
    // Détail
    // -------------------------------------------------------------------------

    public function test_anyone_can_view_event_detail(): void
    {
        $event = Event::factory()->create();

        $response = $this->getJson("/api/v1/events/{$event->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.title', $event->title);
    }

    public function test_viewing_event_increments_views_count(): void
    {
        $event = Event::factory()->create(['views_count' => 0]);

        $this->getJson("/api/v1/events/{$event->id}");

        $this->assertDatabaseHas('events', [
            'id'          => $event->id,
            'views_count' => 1,
        ]);
    }

    public function test_show_returns_404_for_unknown_event(): void
    {
        $this->getJson('/api/v1/events/00000000-0000-0000-0000-000000000000')
            ->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // Création
    // -------------------------------------------------------------------------

    public function test_organizer_can_create_event_for_own_place(): void
    {
        $organizer = User::factory()->organizer()->create();
        $place     = Place::factory()->for($organizer, 'user')->create();
        Sanctum::actingAs($organizer);

        $response = $this->postJson('/api/v1/events', [
            'place_id' => $place->id,
            'title'    => 'Soirée Techno Test',
            'type'     => 'techno',
            'start_at' => now()->addDays(5)->toIso8601String(),
            'is_free'  => true,
            'price'    => 0,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Soirée Techno Test');

        $this->assertDatabaseHas('events', ['title' => 'Soirée Techno Test']);
    }

    public function test_organizer_cannot_create_event_for_other_place(): void
    {
        $organizer1 = User::factory()->organizer()->create();
        $organizer2 = User::factory()->organizer()->create();
        $place      = Place::factory()->for($organizer2, 'user')->create();
        Sanctum::actingAs($organizer1);

        $response = $this->postJson('/api/v1/events', [
            'place_id' => $place->id,
            'title'    => 'Event piraté',
            'type'     => 'techno',
            'start_at' => now()->addDays(5)->toIso8601String(),
            'is_free'  => true,
            'price'    => 0,
        ]);

        $response->assertStatus(403);
    }

    public function test_guest_cannot_create_event(): void
    {
        $this->postJson('/api/v1/events', ['title' => 'Test'])
            ->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // Toggle interested
    // -------------------------------------------------------------------------

    public function test_authenticated_user_can_toggle_interested(): void
    {
        $user  = User::factory()->create();
        $event = Event::factory()->create(['interested_count' => 0]);
        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/events/{$event->id}/interested");

        $response->assertOk()
            ->assertJsonPath('data.interested_count', 1);
    }

    public function test_guest_cannot_toggle_interested(): void
    {
        $event = Event::factory()->create();
        $this->postJson("/api/v1/events/{$event->id}/interested")->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // Events par lieu
    // -------------------------------------------------------------------------

    public function test_anyone_can_list_events_of_a_place(): void
    {
        $place = Place::factory()->create();
        Event::factory()->count(2)->create(['place_id' => $place->id]);
        Event::factory()->count(1)->create(); // autre lieu

        $response = $this->getJson("/api/v1/places/{$place->id}/events");

        $response->assertOk();
        $items = collect($response->json('data.data'));
        $this->assertCount(2, $items);
        $this->assertTrue($items->every(fn ($e) => $e['place_id'] === $place->id));
    }

    // -------------------------------------------------------------------------
    // Événement non publié (correction A3)
    // -------------------------------------------------------------------------

    public function test_unpublished_event_returns_404_for_guest(): void
    {
        $event = Event::factory()->draft()->create();

        $this->getJson("/api/v1/events/{$event->id}")
            ->assertStatus(404);
    }

    public function test_unpublished_event_returns_404_for_regular_user(): void
    {
        $user  = User::factory()->create();
        $event = Event::factory()->draft()->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/events/{$event->id}")
            ->assertStatus(404);
    }

    public function test_owner_can_view_own_unpublished_event(): void
    {
        $organizer = User::factory()->organizer()->create();
        $place     = Place::factory()->for($organizer, 'user')->create();
        $event     = Event::factory()->draft()->create(['place_id' => $place->id]);
        Sanctum::actingAs($organizer);

        $this->getJson("/api/v1/events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $event->id);
    }

    public function test_unpublished_event_does_not_increment_views(): void
    {
        $organizer = User::factory()->organizer()->create();
        $place     = Place::factory()->for($organizer, 'user')->create();
        $event     = Event::factory()->draft()->create(['place_id' => $place->id, 'views_count' => 0]);
        Sanctum::actingAs($organizer);

        $this->getJson("/api/v1/events/{$event->id}");

        $this->assertDatabaseHas('events', ['id' => $event->id, 'views_count' => 0]);
    }

    // -------------------------------------------------------------------------
    // Mes events
    // -------------------------------------------------------------------------

    public function test_organizer_can_list_own_events(): void
    {
        $organizer = User::factory()->organizer()->create();
        $place     = Place::factory()->for($organizer, 'user')->create();
        Event::factory()->count(3)->create(['place_id' => $place->id]);
        Event::factory()->count(2)->create(); // autre organisateur
        Sanctum::actingAs($organizer);

        $response = $this->getJson('/api/v1/my/events');

        $response->assertOk();
        $this->assertCount(3, $response->json('data.data'));
    }

    public function test_guest_cannot_access_my_events(): void
    {
        $this->getJson('/api/v1/my/events')->assertStatus(401);
    }
}
