<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\ConsumableItem;
use App\Domains\Inventory\Models\ConsumableType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class ConsumableItemFactory.
 */
class ConsumableItemFactory extends Factory
{
  protected $model = ConsumableItem::class;

  public function definition()
  {
    return [
      'title' => $this->faker->words(3, true),
      'type_id' => ConsumableType::factory(),
      'quantity' => $this->faker->numberBetween(0, 50),
      'price' => $this->faker->randomFloat(2, 10, 5000),
    ];
  }
}