<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\ComponentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class ComponentTypeFactory.
 */
class ComponentTypeFactory extends Factory
{
  protected $model = ComponentType::class;

  public function definition()
  {
    return [
      'title' => $this->faker->words(2, true),
      'subtitle' => $this->faker->sentence(3),
      'description' => $this->faker->sentence,
    ];
  }
}