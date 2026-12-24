<?php

namespace App\Domains\Inventory\Models;

use Database\Factories\ConsumableItemFactory;

class ConsumableItem extends InventoryItem
{
  const TYPE = ConsumableType::class;

  public static function fields(): array
  {
    return self::defineFields([
      'formFactor',
      'specifications',
      'datasheetURL',
      'quantity',
      'price',
    ]);
  }

  protected static function newFactory()
  {
    return ConsumableItemFactory::new();
  }
}