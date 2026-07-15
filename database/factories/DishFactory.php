<?php

namespace Database\Factories;

use App\Models\Dish;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Dish>
 */
class DishFactory extends Factory
{
    private const DISHES = [
        'veg' => ['Shukto', 'Aloo Posto', 'Dhokar Dalna', 'Cholar Dal', 'Begun Bhaja', 'Lau Ghonto', 'Mochar Ghonto', 'Potol Posto'],
        'non-veg' => ['Shorshe Ilish', 'Kosha Mangsho', 'Chingri Malai Curry', 'Macher Jhol', 'Doi Maach', 'Chicken Rezala', 'Bhapa Ilish', 'Mutton Curry'],
        'dessert' => ['Rasgulla', 'Mishti Doi', 'Sandesh', 'Pantua', 'Payesh', 'Chomchom', 'Rajbhog', 'Patishapta'],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = fake()->randomElement(Dish::CATEGORIES);
        $name = fake()->randomElement(self::DISHES[$category]);

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'category' => $category,
            'description' => fake()->paragraph(3),
            'ingredients' => implode("\n", fake()->words(6)),
            'spices' => implode("\n", fake()->randomElements(
                ['Turmeric', 'Cumin', 'Mustard seeds', 'Panch phoron', 'Green chilli', 'Ginger', 'Garam masala', 'Bay leaf'],
                4
            )),
            'steps' => implode("\n", fake()->sentences(5)),
            'prep_time_minutes' => fake()->numberBetween(10, 60),
            'cook_time_minutes' => fake()->numberBetween(15, 120),
            'servings' => fake()->numberBetween(2, 8),
            'difficulty' => fake()->randomElement(Dish::DIFFICULTIES),
            'image' => null,
        ];
    }

    public function category(string $category): static
    {
        return $this->state(fn () => ['category' => $category]);
    }
}
