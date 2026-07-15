<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DishManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dishes_index_is_public(): void
    {
        $this->get(route('dishes.index'))->assertOk();
    }

    public function test_dish_details_are_public(): void
    {
        $dish = Dish::factory()->create();

        $this->get(route('dishes.show', $dish))
            ->assertOk()
            ->assertSee($dish->name);
    }

    public function test_guests_cannot_create_dishes(): void
    {
        $this->get(route('dishes.create'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_create_a_dish(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('dishes.store'), [
            'name' => 'Shorshe Ilish',
            'category' => 'non-veg',
            'description' => 'Hilsa fish in mustard sauce.',
            'ingredients' => "Hilsa fish\nMustard oil",
            'spices' => "Mustard seeds\nTurmeric\nGreen chilli",
            'steps' => "Marinate the fish.\nCook in mustard gravy.",
            'prep_time_minutes' => 20,
            'cook_time_minutes' => 30,
            'servings' => 4,
            'difficulty' => 'medium',
            'image' => UploadedFile::fake()->image('dish.jpg'),
        ]);

        $dish = Dish::firstWhere('name', 'Shorshe Ilish');

        $this->assertNotNull($dish);
        $response->assertRedirect(route('dishes.show', $dish));
        $this->assertSame($user->id, $dish->user_id);
        $this->assertSame('shorshe-ilish', $dish->slug);
        Storage::disk('public')->assertExists('uploads/dishes/'.$dish->image);
    }

    public function test_dish_can_be_created_with_a_youtube_video(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('dishes.store'), [
            'name' => 'Mishti Doi',
            'category' => 'dessert',
            'description' => 'Sweetened fermented yogurt.',
            'ingredients' => "Milk\nJaggery",
            'spices' => 'Cardamom',
            'steps' => 'Ferment overnight.',
            'difficulty' => 'easy',
            'image' => UploadedFile::fake()->image('doi.jpg'),
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);

        $dish = Dish::firstWhere('name', 'Mishti Doi');

        $this->assertNotNull($dish);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $dish->video_embed_url);
    }

    public function test_non_youtube_video_links_are_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('dishes.store'), [
            'name' => 'Test Dish',
            'category' => 'veg',
            'description' => 'Test.',
            'ingredients' => 'Test',
            'spices' => 'Test',
            'steps' => 'Test.',
            'difficulty' => 'easy',
            'image' => UploadedFile::fake()->image('test.jpg'),
            'video_url' => 'https://example.com/video.mp4',
        ]);

        $response->assertSessionHasErrors('video_url');
    }

    public function test_owner_can_update_their_dish(): void
    {
        $dish = Dish::factory()->create();

        $response = $this->actingAs($dish->user)->put(route('dishes.update', $dish), [
            'name' => 'Updated Name',
            'category' => $dish->category,
            'description' => $dish->description,
            'ingredients' => $dish->ingredients,
            'spices' => $dish->spices,
            'steps' => $dish->steps,
            'difficulty' => $dish->difficulty,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('dishes', ['id' => $dish->id, 'name' => 'Updated Name']);
    }

    public function test_non_owner_cannot_update_a_dish(): void
    {
        $dish = Dish::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->put(route('dishes.update', $dish), [
            'name' => 'Hacked',
            'category' => $dish->category,
            'description' => $dish->description,
            'ingredients' => $dish->ingredients,
            'spices' => $dish->spices,
            'steps' => $dish->steps,
            'difficulty' => $dish->difficulty,
        ])->assertForbidden();
    }

    public function test_owner_can_delete_their_dish(): void
    {
        $dish = Dish::factory()->create();

        $this->actingAs($dish->user)
            ->delete(route('dishes.destroy', $dish))
            ->assertRedirect(route('dishes.index'));

        $this->assertDatabaseMissing('dishes', ['id' => $dish->id]);
    }

    public function test_non_owner_cannot_delete_a_dish(): void
    {
        $dish = Dish::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->delete(route('dishes.destroy', $dish))->assertForbidden();
        $this->assertDatabaseHas('dishes', ['id' => $dish->id]);
    }

    public function test_admin_can_delete_any_dish(): void
    {
        $dish = Dish::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('dishes.destroy', $dish))->assertRedirect(route('dishes.index'));
        $this->assertDatabaseMissing('dishes', ['id' => $dish->id]);
    }
}
