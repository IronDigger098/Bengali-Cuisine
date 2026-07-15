<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_review_a_dish(): void
    {
        $dish = Dish::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reviews.store', $dish), [
            'rating' => 5,
            'body' => 'Delicious!',
        ])->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'dish_id' => $dish->id,
            'user_id' => $user->id,
            'rating' => 5,
        ]);
    }

    public function test_users_cannot_review_their_own_dish(): void
    {
        $dish = Dish::factory()->create();

        $this->actingAs($dish->user)->post(route('reviews.store', $dish), [
            'rating' => 5,
        ]);

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_users_cannot_review_a_dish_twice(): void
    {
        $dish = Dish::factory()->create();
        $user = User::factory()->create();
        Review::factory()->create(['dish_id' => $dish->id, 'user_id' => $user->id]);

        $this->actingAs($user)->post(route('reviews.store', $dish), [
            'rating' => 3,
        ]);

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $dish = Dish::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('reviews.store', $dish), ['rating' => 9])
            ->assertSessionHasErrors('rating');
    }

    public function test_review_author_can_delete_their_review(): void
    {
        $review = Review::factory()->create();

        $this->actingAs($review->user)->delete(route('reviews.destroy', $review))->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_other_users_cannot_delete_a_review(): void
    {
        $review = Review::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->delete(route('reviews.destroy', $review))->assertForbidden();
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }
}
