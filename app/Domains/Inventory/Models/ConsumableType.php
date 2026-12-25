<?php

namespace App\Domains\Inventory\Models;

use Database\Factories\ConsumableTypeFactory;

class ConsumableType extends InventoryType
{
  const CODE_PREFIX = 'CS';
  const ITEM = ConsumableItem::class;

  protected static function newFactory()
  {
    return ConsumableTypeFactory::new();
  }
}