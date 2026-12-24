<?php

namespace App\Domains\Inventory\Models;

use Database\Factories\EquipmentTypeFactory;

class EquipmentType extends InventoryType
{
  const CODE_PREFIX = 'EQ';
  const ITEM = EquipmentItem::class;

  protected static function newFactory()
  {
    return EquipmentTypeFactory::new();
  }
}