<?php

namespace App\Domains\Inventory\Models;

use Database\Factories\EquipmentItemFactory;

class EquipmentItem extends InventoryItem
{
  const TYPE = EquipmentType::class;

  public static function fields(): array
  {
    return self::defineFields([
      'brand',
      'productCode',
      'description',
      'specifications',
      'instructions',
      'isElectrical',
      'powerRating',
      'width',
      'length',
      'height',
      'weight',
      'quantity',
      'price',
    ]);
  }

  protected static function newFactory()
  {
    return EquipmentItemFactory::new();
  }
}