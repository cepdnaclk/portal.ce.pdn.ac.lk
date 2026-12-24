<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\ConsumableType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class ConsumableTypeFactory.
 */
class ConsumableTypeFactory extends Factory
{
  protected $model = ConsumableType::class;

  public function definition()
  {
    return [
      'title' => $this->faker->words(2, true),
      'subtitle' => $this->faker->sentence(3),
      'description' => $this->faker->sentence,
    ];
  }
}
