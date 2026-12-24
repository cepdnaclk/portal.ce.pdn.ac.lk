<?php

namespace App\Domains\Inventory;

use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use App\Domains\Inventory\Models\ConsumableItem;
use App\Domains\Inventory\Models\ConsumableType;
use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\EquipmentType;

class InventoryKind
{
  const KINDS = [
    'components' => ['label' => 'Components', 'singular' => 'Component', 'type' => ComponentType::class, 'item' => ComponentItem::class],
    'consumables' => ['label' => 'Consumables', 'singular' => 'Consumable', 'type' => ConsumableType::class, 'item' => ConsumableItem::class],
    'equipment' => ['label' => 'Equipment', 'singular' => 'Equipment', 'type' => EquipmentType::class, 'item' => EquipmentItem::class],
  ];

  public static function get(string $kind): array
  {
    return self::KINDS[$kind] ?? abort(404);
  }
}