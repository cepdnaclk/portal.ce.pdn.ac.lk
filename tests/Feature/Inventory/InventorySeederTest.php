<?php

namespace Tests\Feature\Inventory;

use App\Domains\Inventory\Models\ComponentType;
use App\Domains\Inventory\Models\ConsumableItem;
use App\Domains\Inventory\Models\ConsumableType;
use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\EquipmentType;
use App\Domains\Inventory\Models\InventoryLocation;
use Database\Seeders\Inventory\InventorySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventorySeederTest extends TestCase
{
  public function test_it_loads_the_old_data_with_ids_and_tree_intact()
  {
    Storage::fake('public');
    Storage::disk('public')->put('inventory/equipment_types/1656746788.jpg', 'x');

    $this->seed(InventorySeeder::class);

    $this->assertSame(61, ComponentType::count());
    $this->assertSame(32, ConsumableType::count());
    $this->assertSame(274, ConsumableItem::count());
    $this->assertSame(20, EquipmentType::count());
    $this->assertSame(144, EquipmentItem::count());

    $this->assertSame('Arduino', ComponentType::find(11)->title);
    $this->assertSame(10, ComponentType::find(11)->parent_id);
    $this->assertNotNull(ConsumableType::find(22)->parent);
    $this->assertSame('EQ/22/1001', EquipmentItem::find(1001)->inventoryCode());

    $this->assertSame(35, InventoryLocation::count());
    $this->assertSame('MakerSpace > Machine Room > Tools Board > Half Sockets Board', InventoryLocation::find(31)->fullTitle());
    $this->assertSame(163, DB::table('inventory_item_locations')->count());
    $this->assertSame(
      ['MakerSpace > Assembling Station', 'MakerSpace > Machine Room > Safety Equipment Rack'],
      EquipmentItem::find(1122)->locations->map->fullTitle()->sort()->values()->all()
    );

    // An image path is kept only when the file is there
    $this->assertSame('inventory/equipment_types/1656746788.jpg', EquipmentType::find(11)->thumb);
    $this->assertNull(EquipmentItem::find(1001)->thumb);
  }

  public function test_it_does_nothing_when_inventory_already_has_rows()
  {
    ComponentType::factory()->create();

    $this->seed(InventorySeeder::class);

    $this->assertSame(1, ComponentType::count());
    $this->assertSame(0, EquipmentType::count());
  }

  public function test_it_does_nothing_when_a_location_exists()
  {
    InventoryLocation::factory()->create();

    $this->seed(InventorySeeder::class);

    $this->assertSame(1, InventoryLocation::count());
    $this->assertSame(0, ComponentType::count());
  }
}
