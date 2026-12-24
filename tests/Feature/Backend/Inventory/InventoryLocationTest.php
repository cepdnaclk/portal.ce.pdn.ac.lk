<?php

namespace Tests\Feature\Backend\Inventory;

use App\Domains\Auth\Models\User;
use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\InventoryLocation;
use Tests\TestCase;

class InventoryLocationTest extends TestCase
{
  private $url = '/dashboard/inventory/locations';

  public function test_names_are_unique_only_inside_the_same_parent()
  {
    $this->loginAsInventoryManager();
    [$a, $b] = InventoryLocation::factory()->count(2)->create();
    $drawer = InventoryLocation::factory()->create(['title' => 'Drawer 01', 'parent_id' => $a->id]);

    $this->post($this->url, ['title' => 'Drawer 01', 'parent_id' => $a->id])->assertSessionHasErrors('title');
    $this->post($this->url, ['title' => 'Drawer 01', 'parent_id' => $b->id])->assertSessionHasNoErrors();
    $this->put("{$this->url}/{$drawer->id}", ['title' => 'Drawer 01', 'parent_id' => $a->id])->assertSessionHasNoErrors();
  }

  public function test_the_location_page_lists_items_in_sub_locations()
  {
    $this->loginAsInventoryManager();
    $room = InventoryLocation::factory()->create();
    $rack = InventoryLocation::factory()->create(['parent_id' => $room->id]);
    $item = EquipmentItem::factory()->create(['title' => 'Claw Hammer']);
    $item->locations()->attach($rack);

    $this->get("{$this->url}/{$room->id}")
      ->assertOk()->assertSee('Claw Hammer')->assertSee($item->inventoryCode());
  }

  public function test_all_location_pages_load()
  {
    $this->loginAsInventoryManager();
    $parent = InventoryLocation::factory()->create(['title' => 'Parent Room']);
    $child = InventoryLocation::factory()->create(['title' => 'Child Rack', 'parent_id' => $parent->id]);

    $this->get('/dashboard/inventory')->assertOk()->assertSee('dashboard/inventory/locations');
    $this->get($this->url)->assertOk()->assertSee('Parent Room &gt; Child Rack', false);
    $this->get("{$this->url}/create")->assertOk()->assertSee('Parent Room &gt; Child Rack', false);
    $this->get("{$this->url}/{$parent->id}")->assertOk()->assertSee('Child Rack')->assertSee('No items at this location');
    $this->get("{$this->url}/edit/{$parent->id}")->assertOk()->assertDontSee('Parent Room &gt; Child Rack', false);
    $this->get("{$this->url}/delete/{$child->id}")->assertOk()->assertSee('value="Delete"', false);
    $this->get("{$this->url}/999")->assertRedirect();
  }

  public function test_a_location_can_be_created_updated_and_deleted()
  {
    $this->loginAsInventoryManager();

    $this->post($this->url, ['title' => 'Lab', 'parent_id' => ''])
      ->assertRedirect(route('dashboard.inventory.locations.index'))->assertSessionHas('Success');
    $location = InventoryLocation::firstWhere('title', 'Lab');
    $this->assertNull($location->parent_id);

    $this->put("{$this->url}/{$location->id}", ['title' => 'Store'])->assertSessionHasNoErrors();
    $this->assertSame('Store', $location->fresh()->title);

    $this->delete("{$this->url}/{$location->id}")->assertRedirect(route('dashboard.inventory.locations.index'));
    $this->assertNull($location->fresh());
  }

  public function test_a_duplicate_root_name_is_rejected()
  {
    $this->loginAsInventoryManager();
    InventoryLocation::factory()->create(['title' => 'Lab']);

    $this->post($this->url, ['title' => 'Lab', 'parent_id' => ''])->assertSessionHasErrors('title');
  }

  public function test_a_location_cannot_be_moved_under_itself_or_a_descendant()
  {
    $this->loginAsInventoryManager();
    $a = InventoryLocation::factory()->create();
    $b = InventoryLocation::factory()->create(['parent_id' => $a->id]);

    foreach ([$a->id, $b->id] as $parentId) {
      $this->put("{$this->url}/{$a->id}", ['title' => 'A', 'parent_id' => $parentId])
        ->assertSessionHasErrors('parent_id');
    }
  }

  public function test_a_location_in_use_is_not_deleted()
  {
    $this->loginAsInventoryManager();
    $withItem = InventoryLocation::factory()->create();
    EquipmentItem::factory()->create(['title' => 'Blocking Item'])->locations()->attach($withItem);
    $withChild = InventoryLocation::factory()->create();
    InventoryLocation::factory()->create(['title' => 'Blocking Child', 'parent_id' => $withChild->id]);

    foreach ([[$withItem, 'Blocking Item'], [$withChild, 'Blocking Child']] as [$location, $blocker]) {
      $this->get("{$this->url}/delete/{$location->id}")->assertOk()->assertSee($blocker)->assertDontSee('value="Delete"', false);
      $this->delete("{$this->url}/{$location->id}")
        ->assertRedirect(route('dashboard.inventory.locations.index'))
        ->assertSessionHasErrors();
      $this->assertNotNull($location->fresh());
    }
  }

  public function test_a_viewer_can_view_but_not_edit()
  {
    $user = User::factory()->user()->create();
    $user->givePermissionTo('user.access.inventory.viewer');
    $this->actingAs($user);
    $location = InventoryLocation::factory()->create(['title' => 'Lab']);

    $this->get($this->url)->assertOk()
      ->assertDontSee("locations/edit/{$location->id}")->assertDontSee("locations/delete/{$location->id}");
    $this->get("{$this->url}/{$location->id}")->assertOk()->assertDontSee("locations/edit/{$location->id}");
    $this->get("{$this->url}/create")->assertRedirect();
    $this->post($this->url, ['title' => 'Nope'])->assertRedirect();
    $this->put("{$this->url}/{$location->id}", ['title' => 'Nope'])->assertRedirect();
    $this->delete("{$this->url}/{$location->id}")->assertRedirect();

    $this->assertSame(['Lab'], InventoryLocation::pluck('title')->all());
  }
}
