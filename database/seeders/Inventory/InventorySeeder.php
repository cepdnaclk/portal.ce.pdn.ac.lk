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
    // Fixed IDs would collide with, or attach to, records that are already there
    foreach (['component_types', 'consumable_types', 'equipment_types', 'inventory_locations'] as $table) {
      if (DB::table($table)->exists()) {
        optional($this->command)->warn('Inventory is not empty, nothing seeded.');

        return;
      }
    }

    $this->call(self::SEEDERS);
  }
}
