<?php

namespace Database\Seeders;

use App\Models\Dish;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Demo admin + demo user (password: "password")
        $admin = User::factory()->admin()->create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@example.com',
        ]);

        $demo = User::factory()->create([
            'name' => 'Demo User',
            'username' => 'demo',
            'email' => 'demo@example.com',
        ]);

        $users = User::factory(8)->create()->push($admin)->push($demo);

        // Dishes spread across users and categories
        $dishes = collect();
        foreach (['veg', 'non-veg', 'dessert'] as $category) {
            $dishes = $dishes->merge(
                Dish::factory(8)
                    ->category($category)
                    ->recycle($users)
                    ->create()
            );
        }

        // Reviews: each user reviews a few dishes they don't own
        $users->each(function (User $user) use ($dishes) {
            $dishes->where('user_id', '!=', $user->id)
                ->random(min(5, $dishes->where('user_id', '!=', $user->id)->count()))
                ->each(fn (Dish $dish) => Review::factory()->create([
                    'user_id' => $user->id,
                    'dish_id' => $dish->id,
                ]));

            // ...and favorites a few
            $user->favorites()->syncWithoutDetaching(
                $dishes->where('user_id', '!=', $user->id)->random(4)->pluck('id')
            );
        });
    }
}
