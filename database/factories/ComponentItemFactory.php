<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class ComponentItemFactory.
 */
class ComponentItemFactory extends Factory
{
  protected $model = ComponentItem::class;

  public function definition()
  {
    return [
      'title' => $this->faker->words(3, true),
      'type_id' => ComponentType::factory(),
      'quantity' => $this->faker->numberBetween(0, 50),
      'price' => $this->faker->randomFloat(2, 10, 5000),
    ];
  }
}