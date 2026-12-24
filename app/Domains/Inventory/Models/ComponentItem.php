<?php

namespace App\Domains\Inventory\Models;

use Database\Factories\ComponentItemFactory;

class ComponentItem extends InventoryItem
{
  const TYPE = ComponentType::class;

  public static function fields(): array
  {
    return self::defineFields([
      'brand',
      'productCode',
      'description',
      'specifications',
      'datasheet',
      'quantity',
      'price',
    ]);
  }

  protected static function newFactory()
  {
    return ComponentItemFactory::new();
  }
}