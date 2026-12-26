<?php

namespace Tests\Feature\Inventory;

use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\EquipmentType;
use App\Domains\Inventory\Models\InventoryLocation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryLocationModelTest extends TestCase
{
  public function test_an_item_keeps_its_locations_when_its_type_changes()
  {
    $item = EquipmentItem::factory()->create();
    $item->locations()->attach(InventoryLocation::factory()->create());

    $item->update(['type_id' => EquipmentType::factory()->create()->id]);

    $this->assertCount(1, $item->fresh()->locations);
  }

  public function test_items_of_different_kinds_with_the_same_id_do_not_share_locations()
  {
    $component = ComponentItem::factory()->create(['id' => 1001]);
    $equipment = EquipmentItem::factory()->create(['id' => 1001]);
    $component->locations()->attach(InventoryLocation::factory()->create());

    $this->assertCount(0, $equipment->locations);
  }

  public function test_items_by_kind_includes_sub_locations_once()
  {
    $room = InventoryLocation::factory()->create();
    $rack = InventoryLocation::factory()->create(['parent_id' => $room->id]);
    $item = EquipmentItem::factory()->create();
    $item->locations()->attach([$room->id, $rack->id]);

    $found = $room->itemsByKind();
    $this->assertSame(['equipment'], array_keys($found));
    $this->assertSame([$item->id], $found['equipment']->pluck('id')->all());
  }

  public function test_full_title_and_cycle_safety()
  {
    $lab = InventoryLocation::factory()->create(['title' => 'Lab']);
    $rack = InventoryLocation::factory()->create(['title' => 'Rack', 'parent_id' => $lab->id]);
    $drawer = InventoryLocation::factory()->create(['title' => 'Drawer', 'parent_id' => $rack->id]);

    $this->assertSame('Lab > Rack > Drawer', $drawer->fullTitle());
    $this->assertSame('Lab > Rack > Drawer', InventoryLocation::fullTitleList()[$drawer->id]);

    DB::table('inventory_locations')->where('id', $lab->id)->update(['parent_id' => $drawer->id]);

    $this->assertIsString($lab->fresh()->fullTitle());
    $this->assertCount(3, $lab->fresh()->selfAndDescendantIds());
    $this->assertCount(3, InventoryLocation::fullTitleList());
  }

  public function test_deleting_an_item_removes_its_links()
  {
    $location = InventoryLocation::factory()->create();
    $component = ComponentItem::factory()->create(['id' => 1001]);
    $equipment = EquipmentItem::factory()->create(['id' => 1001]);
    $component->locations()->attach($location);
    $equipment->locations()->attach($location);

    $component->delete();

    $this->assertSame(
      [EquipmentItem::class],
      DB::table('inventory_item_locations')->pluck('item_type')->all()
    );
  }

  public function test_a_location_in_use_cannot_be_deleted_in_the_database()
  {
    $parent = InventoryLocation::factory()->create();
    InventoryLocation::factory()->create(['parent_id' => $parent->id]);
    $shelf = InventoryLocation::factory()->create();
    EquipmentItem::factory()->create()->locations()->attach($shelf);

    foreach ([$parent, $shelf] as $location) {
      $this->assertTrue($location->isInUse());

      try {
        $location->delete();
        $this->fail('A location in use was deleted');
      } catch (QueryException $e) {
        $this->assertDatabaseHas('inventory_locations', ['id' => $location->id]);
      }
    }

    $this->assertFalse(InventoryLocation::factory()->create()->isInUse());
  }
}
