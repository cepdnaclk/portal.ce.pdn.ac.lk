<?php

namespace Database\Factories;

use App\Domains\Inventory\Models\InventoryLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Class InventoryLocationFactory.
 */
class InventoryLocationFactory extends Factory
{
  protected $model = InventoryLocation::class;

  public function definition()
  {
    return [
      'title' => $this->faker->words(2, true),
    ];
  }
}
