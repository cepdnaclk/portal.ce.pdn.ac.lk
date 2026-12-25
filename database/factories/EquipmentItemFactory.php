<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\EquipmentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class EquipmentItemFactory.
 */
class EquipmentItemFactory extends Factory
{
  protected $model = EquipmentItem::class;

  public function definition()
  {
    return [
      'title' => $this->faker->words(3, true),
      'type_id' => EquipmentType::factory(),
      'quantity' => $this->faker->numberBetween(0, 50),
      'price' => $this->faker->randomFloat(2, 10, 5000),
    ];
  }
}
