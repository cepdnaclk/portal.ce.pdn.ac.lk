<?php

namespace Database\Seeders\Inventory;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample inventory from the old system. The old system had no component items.
 *
 * Images are optional: copy the old public/img/{table} folders into
 * storage/app/public/inventory/ before seeding.
 */
class InventorySeeder extends Seeder
{
  public const NOT_EMPTY = 'Inventory is not empty, nothing seeded.';

  private const SEEDERS = [
    ComponentTypeSeeder::class,
    ConsumableTypeSeeder::class,
    ConsumableItemSeeder::class,
    EquipmentTypeSeeder::class,
    EquipmentItemSeeder::class,
    LocationSeeder::class,
    ItemLocationSeeder::class,
  ];

  public function run()
  {
    if (! self::isEmpty()) {
      optional($this->command)->warn(self::NOT_EMPTY);

      return;
    }

    $this->call(self::SEEDERS);
  }

  /** Fixed IDs would collide with, or attach to, records that are already there */
  public static function isEmpty(): bool
  {
    foreach (['component_types', 'consumable_types', 'equipment_types', 'inventory_locations'] as $table) {
      if (DB::table($table)->exists()) {
        return false;
      }
    }

    return true;
  }
}
