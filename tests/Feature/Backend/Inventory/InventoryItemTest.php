<?php

namespace Tests\Feature\Backend\Inventory;

use App\Domains\Auth\Models\User;
use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use App\Domains\Inventory\Models\ConsumableType;
use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Http\Livewire\Backend\InventoryItemTable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InventoryItemTest extends TestCase
{
  public static function kinds(): array
  {
    return [['components'], ['consumables'], ['equipment']];
  }

  /** A valid value for every field of the kind. */
  private function values(string $class, int $seed): array
  {
    $values = [];

    foreach ($class::fields() as $name => $field) {
      $values[$name] = [
        'text' => "{$name} {$seed}",
        'textarea' => "{$name} text {$seed}",
        'url' => "https://example.com/{$name}/{$seed}",
        'checkbox' => (string) ($seed % 2),
        'number' => $name === 'quantity' ? $seed : $seed + 0.5,
      ][$field['input']];
    }

    return $values;
  }

  /** @dataProvider kinds */
  public function test_all_item_pages_load(string $kind)
  {
    $this->loginAsInventoryManager();
    ['type' => $typeClass, 'item' => $itemClass] = InventoryKind::get($kind);
    $type = $typeClass::factory()->create(['title' => 'Sample Category']);
    $item = $itemClass::factory()->create(['title' => 'Sample Item', 'type_id' => $type->id]);
    $base = "/dashboard/inventory/{$kind}/items";

    $this->get($base)->assertOk()->assertSee('Sample Item')->assertSee('Sample Category')
      ->assertSee($item->inventoryCode())->assertSee("dashboard/inventory/{$kind}/types");
    $this->get("{$base}/create")->assertOk()->assertSee('Sample Category');
    $this->get("{$base}/{$item->id}")->assertOk()->assertSee($item->inventoryCode())->assertSee('N/A');
    $this->get("{$base}/edit/{$item->id}")->assertOk()->assertSee('Sample Item');
    $this->get("{$base}/delete/{$item->id}")->assertOk()->assertSee('btn-danger', false);
  }

  /** @dataProvider kinds */
  public function test_an_item_can_be_created_updated_and_deleted(string $kind)
  {
    Storage::fake('public');
    $this->loginAsInventoryManager();
    ['type' => $typeClass, 'item' => $itemClass] = InventoryKind::get($kind);
    $type = $typeClass::factory()->create();
    $base = "/dashboard/inventory/{$kind}/items";
    $index = route('dashboard.inventory.items.index', $kind);

    $created = $this->values($itemClass, 3);
    $this->post($base, $created + [
      'title' => 'New Item',
      'type_id' => $type->id,
      'thumb' => UploadedFile::fake()->image('i.png', 500, 400),
    ])->assertSessionHasNoErrors()->assertRedirect($index);

    $item = $itemClass::firstWhere('title', 'New Item');
    $thumb = $item->thumb;
    Storage::disk('public')->assertExists($thumb);
    foreach ($created as $name => $value) {
      $this->assertTrue($value == $item->$name, "{$name} was not saved on create");
    }

    $updated = $this->values($itemClass, 4);
    $this->put("{$base}/{$item->id}", $updated + ['title' => 'Renamed', 'type_id' => $type->id])
      ->assertSessionHasNoErrors()->assertRedirect($index);

    $item->refresh();
    $this->assertSame('Renamed', $item->title);
    $this->assertSame($thumb, $item->thumb);
    foreach ($updated as $name => $value) {
      $this->assertTrue($value == $item->$name, "{$name} was not saved on update");
    }

    $this->delete("{$base}/{$item->id}")->assertRedirect($index);
    $this->assertNull($itemClass::find($item->id));
  }

  public function test_clearing_the_electrical_checkbox_is_saved()
  {
    $this->loginAsInventoryManager();
    $item = EquipmentItem::factory()->create(['isElectrical' => true]);

    $this->put("/dashboard/inventory/equipment/items/{$item->id}", [
      'title' => $item->title, 'type_id' => $item->type_id, 'isElectrical' => '0',
    ])->assertSessionHasNoErrors();

    $this->assertFalse((bool) $item->fresh()->isElectrical);
  }

  public function test_the_checkbox_stays_cleared_after_a_failed_submit()
  {
    $this->loginAsInventoryManager();
    $item = EquipmentItem::factory()->create(['isElectrical' => true]);
    $url = "/dashboard/inventory/equipment/items/edit/{$item->id}";

    $this->from($url)->followingRedirects()
      ->put("/dashboard/inventory/equipment/items/{$item->id}", ['title' => '', 'isElectrical' => '0'])
      ->assertSee('<input type="hidden" name="isElectrical" value="0">', false)
      ->assertDontSee('checked="checked"', false);
  }

  public function test_html_in_text_fields_is_escaped()
  {
    $this->loginAsInventoryManager();
    $item = ComponentItem::factory()->create(['description' => "<script>alert(1)</script>\nline two"]);

    $this->get("/dashboard/inventory/components/items/{$item->id}")
      ->assertDontSee('<script>alert(1)</script>', false)
      ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;<br />', false);
  }

  public function test_a_type_from_another_kind_is_rejected()
  {
    $this->loginAsInventoryManager();
    ConsumableType::factory()->create(['id' => 999]);

    $this->post('/dashboard/inventory/components/items', ['title' => 'Wrong', 'type_id' => 999])
      ->assertSessionHasErrors('type_id');

    $this->assertDatabaseMissing('component_items', ['title' => 'Wrong']);
  }

  public function test_a_non_http_datasheet_is_not_a_link()
  {
    $this->loginAsInventoryManager();
    $bad = ComponentItem::factory()->create(['datasheet' => 'javascript:alert(1)']);
    $good = ComponentItem::factory()->create(['datasheet' => 'https://example.com/d.pdf']);

    $this->get("/dashboard/inventory/components/items/{$bad->id}")
      ->assertSee('javascript:alert(1)')->assertDontSee('href="javascript:', false);
    $this->get("/dashboard/inventory/components/items/{$good->id}")
      ->assertSee('href="https://example.com/d.pdf"', false);
  }

  public function test_negative_quantity_is_rejected()
  {
    $this->loginAsInventoryManager();
    $type = ComponentType::factory()->create();

    $this->post('/dashboard/inventory/components/items', ['title' => 'Neg', 'type_id' => $type->id, 'quantity' => -1])
      ->assertSessionHasErrors('quantity');
  }

  public function test_the_table_filters_by_category()
  {
    $this->loginAsInventoryManager();
    $wanted = ComponentItem::factory()->create(['title' => 'Wanted Item']);
    ComponentItem::factory()->create(['title' => 'Other Item']);

    Livewire::test(InventoryItemTable::class, ['kind' => 'components'])
      ->set('filterComponents.category', $wanted->type_id)
      ->assertSee('Wanted Item')
      ->assertDontSee('Other Item');
  }

  public function test_a_viewer_cannot_edit()
  {
    $user = User::factory()->user()->create();
    $user->givePermissionTo('user.access.inventory.viewer');
    $this->actingAs($user);
    $item = ComponentItem::factory()->create(['title' => 'Untouched']);
    $base = '/dashboard/inventory/components/items';

    $this->get($base)->assertOk()
      ->assertDontSee("items/edit/{$item->id}")->assertDontSee("items/delete/{$item->id}");
    $this->get("{$base}/{$item->id}")->assertOk();
    $this->get("{$base}/edit/{$item->id}")->assertRedirect();
    $this->put("{$base}/{$item->id}", ['title' => 'Changed', 'type_id' => $item->type_id])->assertRedirect();
    $this->delete("{$base}/{$item->id}")->assertRedirect();
    $this->assertSame('Untouched', $item->fresh()->title);
  }

  /** @dataProvider kinds */
  public function test_locations_are_saved_and_cleared_with_the_item(string $kind)
  {
    $this->loginAsInventoryManager();
    $item = InventoryKind::get($kind)['item']::factory()->create();
    [$a, $b] = InventoryLocation::factory()->count(2)->create();
    $url = "/dashboard/inventory/{$kind}/items/{$item->id}";
    $data = ['title' => $item->title, 'type_id' => $item->type_id];

    $this->put($url, $data + ['locations' => [$a->id, $b->id]])->assertSessionHasNoErrors();
    $this->assertCount(2, $item->fresh()->locations);

    $this->put($url, $data)->assertSessionHasNoErrors();
    $this->assertCount(2, $item->fresh()->locations);

    $this->put($url, $data + ['locations' => ''])->assertSessionHasNoErrors();
    $this->assertCount(0, $item->fresh()->locations);
  }

  public function test_an_item_can_be_created_with_locations()
  {
    $this->loginAsInventoryManager();
    $type = ComponentType::factory()->create();
    $location = InventoryLocation::factory()->create();

    $this->post('/dashboard/inventory/components/items', [
      'title' => 'Placed Item', 'type_id' => $type->id, 'locations' => [$location->id],
    ])->assertSessionHasNoErrors();

    $this->assertSame([$location->id], ComponentItem::firstWhere('title', 'Placed Item')->locations->modelKeys());
  }

  public function test_an_unknown_location_is_rejected()
  {
    $this->loginAsInventoryManager();
    $item = ComponentItem::factory()->create(['title' => 'Untouched']);
    $location = InventoryLocation::factory()->create();

    $this->put("/dashboard/inventory/components/items/{$item->id}", [
      'title' => 'Changed', 'type_id' => $item->type_id, 'locations' => [$location->id, 999],
    ])->assertSessionHasErrors('locations.1');

    $this->assertSame('Untouched', $item->fresh()->title);
    $this->assertCount(0, $item->fresh()->locations);
  }

  public function test_the_form_ticks_the_current_locations()
  {
    $this->loginAsInventoryManager();
    $item = ComponentItem::factory()->create();
    $edit = "/dashboard/inventory/components/items/edit/{$item->id}";

    $this->get($edit)->assertSee('No locations yet')->assertSee(route('dashboard.inventory.locations.create'));

    $lab = InventoryLocation::factory()->create(['title' => 'Lab']);
    $rack = InventoryLocation::factory()->create(['title' => 'Rack', 'parent_id' => $lab->id]);
    $item->locations()->attach($rack);
    $ticked = "value=\"{$rack->id}\" id=\"location-{$rack->id}\" checked";

    $this->get($edit)->assertSee('Lab &gt; Rack', false)->assertSee($ticked, false)
      ->assertDontSee("id=\"location-{$lab->id}\" checked", false);

    // Unticking everything survives a failed submit
    $this->from($edit)->followingRedirects()
      ->put("/dashboard/inventory/components/items/{$item->id}", ['title' => '', 'locations' => ''])
      ->assertDontSee($ticked, false);

    $this->get("/dashboard/inventory/components/items/{$item->id}")
      ->assertSee('href="' . route('dashboard.inventory.locations.show', $rack->id) . '"', false)
      ->assertSee('Lab &gt; Rack', false);
  }

  public function test_an_imported_non_url_datasheet_is_a_text_input()
  {
    $this->loginAsAdmin();
    $item = \App\Domains\Inventory\Models\ComponentItem::factory()->create(['datasheet' => 'www.ti.com/x.pdf']);

    $html = $this->get("/dashboard/inventory/components/items/edit/{$item->id}")->assertOk()->getContent();

    $this->assertMatchesRegularExpression('/<input[^>]*name="datasheet"[^>]*type="text"/', $html);
  }
}
