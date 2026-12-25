<?php

namespace App\Domains\Inventory\Models;

use Database\Factories\ComponentTypeFactory;

class ComponentType extends InventoryType
{
  const CODE_PREFIX = 'CM';
  const ITEM = ComponentItem::class;

  protected static function newFactory()
  {
    return ComponentTypeFactory::new();
  }
}