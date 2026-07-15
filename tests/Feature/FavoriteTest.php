<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_favorite_a_dish(): void
    {
        $dish = Dish::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('dishes.favorite', $dish))->assertRedirect();

        $this->assertDatabaseHas('favorites', [
            'user_id' => $user->id,
            'dish_id' => $dish->id,
        ]);
    }

    public function test_favoriting_again_removes_the_favorite(): void
    {
        $dish = Dish::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('dishes.favorite', $dish));
        $this->actingAs($user)->post(route('dishes.favorite', $dish));

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $user->id,
            'dish_id' => $dish->id,
        ]);
    }

    public function test_guests_cannot_favorite(): void
    {
        $dish = Dish::factory()->create();

        $this->post(route('dishes.favorite', $dish))->assertRedirect(route('login'));
    }
}
