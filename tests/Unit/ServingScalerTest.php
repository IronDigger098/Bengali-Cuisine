<?php

namespace Tests\Unit;

use App\Models\Dish;
use App\Services\ServingScaler;
use PHPUnit\Framework\TestCase;

class ServingScalerTest extends TestCase
{
    private function dish(array $attributes = []): Dish
    {
        return new Dish(array_merge([
            'name' => 'Test Dish',
            'category' => 'veg',
            'servings' => 4,
            'ingredients' => "500 g chicken\n2 tbsp mustard oil\n1/2 tsp turmeric\n4 green chilies",
            'spices' => "1 tsp cumin\nsalt to taste",
        ], $attributes));
    }

    public function test_doubles_quantities(): void
    {
        $scaled = (new ServingScaler)->scale($this->dish(), 8);

        $this->assertNotNull($scaled);
        $this->assertStringContainsString('1000 g chicken', $scaled[0]);
        $this->assertStringContainsString('4 tbsp mustard oil', $scaled[1]);
        $this->assertStringContainsString('1 tsp turmeric', $scaled[2]);
    }

    public function test_scales_to_odd_target_with_fractions(): void
    {
        $scaled = (new ServingScaler)->scale($this->dish(), 6);

        // 2 tbsp * 1.5 = 3, 1/2 tsp * 1.5 = 3/4
        $this->assertStringContainsString('3 tbsp mustard oil', $scaled[1]);
        $this->assertStringContainsString('¾ tsp turmeric', $scaled[2]);
    }

    public function test_unparseable_lines_marked_adjust_to_taste(): void
    {
        $scaled = (new ServingScaler)->scale($this->dish(), 8);

        $this->assertStringContainsString('salt to taste — adjust to taste', end($scaled));
    }

    public function test_returns_null_without_servings(): void
    {
        $this->assertNull((new ServingScaler)->scale($this->dish(['servings' => null]), 8));
    }

    public function test_returns_null_for_prose_recipes(): void
    {
        $dish = $this->dish([
            'ingredients' => null,
            'spices' => 'Use shrimp alongside a tender coconut. Incorporate onion and garlic for flavor.',
        ]);

        $this->assertNull((new ServingScaler)->scale($dish, 8));
    }

    public function test_same_target_returns_identity(): void
    {
        $scaled = (new ServingScaler)->scale($this->dish(), 4);

        $this->assertStringContainsString('500 g chicken', $scaled[0]);
        $this->assertStringContainsString('2 tbsp mustard oil', $scaled[1]);
    }
}
