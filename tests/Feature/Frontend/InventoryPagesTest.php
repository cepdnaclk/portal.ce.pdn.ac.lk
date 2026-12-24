<?php

namespace Tests\Feature\Frontend;

use App\Domains\Auth\Models\User;
use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use App\Domains\Inventory\Models\InventoryLocation;
use Tests\TestCase;

class InventoryPagesTest extends TestCase
{
  public function kinds(): array
  {
    return [['components'], ['consumables'], ['equipment']];
  }

  /** @dataProvider kinds */
  public function test_a_guest_can_browse_every_page(string $kind)
  {
    ['type' => $typeClass, 'item' => $itemClass] = InventoryKind::get($kind);
    $root = $typeClass::factory()->create(['title' => 'Root Type']);
    $child = $typeClass::factory()->create(['title' => 'Child Type', 'parent_id' => $root->id]);
    $item = $itemClass::factory()->create(['title' => 'Sample Item', 'type_id' => $child->id, 'price' => 4321.5]);

    $this->get("/inventory/{$kind}")->assertOk()->assertSee('Root Type')->assertDontSee('Child Type');
    $this->get("/inventory/{$kind}/all")->assertOk()->assertSee('Sample Item')->assertDontSee('4321.5');
    $this->get("/inventory/{$kind}/category/{$root->id}")->assertOk()->assertSee('Child Type');
    $this->get("/inventory/{$kind}/item/{$item->id}")->assertOk()
      ->assertSee($item->inventoryCode())->assertSee('Root Type')->assertDontSee('4321.5');
  }

  public function test_the_kinds_are_linked_from_the_intranet_and_not_the_public_nav()
  {
    $this->get('/')->assertDontSee('href="' . url('inventory'), false);
    $this->get('/inventory')->assertNotFound();

    $this->actingAs(User::factory()->user()->create());
    $page = $this->get('/intranet')->assertOk();

    foreach (array_keys(InventoryKind::KINDS) as $kind) {
      $page->assertSee('href="' . route('frontend.inventory.kind', $kind) . '"', false);
    }
  }

  public function test_html_in_an_item_description_is_escaped()
  {
    $item = ComponentItem::factory()->create([
      'description' => "<script>alert(1)</script>\nline two",
      'datasheet' => 'javascript:alert(2)',
    ]);

    $this->get("/inventory/components/item/{$item->id}")
      ->assertDontSee('<script>alert(1)</script>', false)
      ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;<br />', false)
      ->assertDontSee('href="javascript:', false);
  }

  public function test_vue_does_not_compile_inventory_text()
  {
    // Blade escaping leaves {{ }} alone, and Vue would run it inside #app
    $payload = '{{ 7*7 }}';
    $type = ComponentType::factory()->create(['title' => $payload]);
    $item = ComponentItem::factory()->create(['title' => $payload, 'type_id' => $type->id, 'brand' => $payload]);

    foreach (['', '/all', "/category/{$type->id}", "/item/{$item->id}"] as $path) {
      $dom = new \DOMDocument();
      @$dom->loadHTML($this->get("/inventory/components{$path}")->assertOk()->getContent());
      $xpath = new \DOMXPath($dom);
      $inApp = "//div[@id='app']//text()[contains(., '{$payload}')]";

      $this->assertGreaterThan(0, $xpath->query($inApp)->length, $path);
      $this->assertSame(0, $xpath->query("{$inApp}[not(ancestor::*[@v-pre])]")->length, $path);
    }
  }

  public function test_an_empty_category_says_so()
  {
    $type = ComponentType::factory()->create();

    $this->get("/inventory/components/category/{$type->id}")
      ->assertOk()->assertSee('No items listed under this category yet');
  }

  public function test_long_lists_are_paged()
  {
    $type = ComponentType::factory()->create();
    ComponentItem::factory()->count(36)->create(['type_id' => $type->id]);
    ComponentItem::factory()->create(['type_id' => $type->id, 'title' => 'Thirty Seventh']);

    $this->get('/inventory/components/all')->assertDontSee('Thirty Seventh')->assertSee('page=2');
    $this->get('/inventory/components/all?page=2')->assertSee('Thirty Seventh');
  }

  public function test_the_edit_link_shows_only_to_editors()
  {
    $item = ComponentItem::factory()->create();
    $url = "/inventory/components/item/{$item->id}";
    $edit = "dashboard/inventory/components/items/edit/{$item->id}";

    $this->get($url)->assertDontSee($edit);
    $this->loginAsInventoryManager();
    $this->get($url)->assertSee($edit);
  }

  public function test_a_guest_sees_full_location_paths()
  {
    $lab = InventoryLocation::factory()->create(['title' => 'Lab']);
    $rack = InventoryLocation::factory()->create(['title' => 'Rack', 'parent_id' => $lab->id]);
    [$placed, $loose] = ComponentItem::factory()->count(2)->create();
    $placed->locations()->attach($rack);

    $this->get("/inventory/components/item/{$placed->id}")->assertOk()->assertSee('Lab &gt; Rack', false);
    $this->get("/inventory/components/item/{$loose->id}")->assertOk()->assertDontSee('Locations');
  }
}
