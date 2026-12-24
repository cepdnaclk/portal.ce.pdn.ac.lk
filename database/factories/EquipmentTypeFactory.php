<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\EquipmentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class EquipmentTypeFactory.
 */
class EquipmentTypeFactory extends Factory
{
  protected $model = EquipmentType::class;

  public function definition()
  {
    return [
      'title' => $this->faker->words(2, true),
      'subtitle' => $this->faker->sentence(3),
      'description' => $this->faker->sentence,
    ];
  }
}
