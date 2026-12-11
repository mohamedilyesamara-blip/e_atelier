<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Robe '.fake()->words(2, true),
            'description' => fake()->sentence(),
            'price' => fake()->numberBetween(200, 1200) * 10,
        ];
    }

    /**
     * Indicate that the product is a "coup de cœur" of the homepage.
     */
    public function featured(?int $position = null): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
            'featured_position' => $position,
        ]);
    }

    /**
     * Give the product one size/colour with pieces left (0 makes it sold out).
     */
    public function inStock(int $stock = 5): static
    {
        return $this->afterCreating(fn (Product $product) => $product->variants()->create([
            'size' => 'M',
            'color' => 'Noir',
            'stock' => $stock,
        ]));
    }

    /**
     * Indicate that the product is on sale, with no end date unless given.
     */
    public function onSale(int $percent = 20, mixed $endsAt = null): static
    {
        return $this->state(fn (array $attributes) => [
            'sale_price' => $attributes['price'] * (100 - $percent) / 100,
            'sale_ends_at' => $endsAt,
        ]);
    }
}
