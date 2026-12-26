<?php

namespace Tests\Feature\API;

use App\Domains\Email\Models\ApiKey;
use App\Domains\Email\Models\PortalApp;
use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use Tests\TestCase;

class InventoryApiTest extends TestCase
{
  public static function kinds(): array
  {
    return [['components'], ['consumables'], ['equipment']];
  }

  /** @dataProvider kinds */
  public function test_lists_and_details_have_the_documented_shape(string $kind)
  {
    ['type' => $typeClass, 'item' => $itemClass] = InventoryKind::get($kind);
    $type = $typeClass::factory()->create(['title' => 'Sample Type']);
    $item = $itemClass::factory()->create(['title' => 'Sample Item', 'type_id' => $type->id]);
    $base = "/api/inventory/v1/{$kind}";

    $typeKeys = ['id', 'code', 'title', 'subtitle', 'description', 'parent_id', 'thumb_url', 'created_at', 'updated_at'];
    $publicFields = array_values(array_diff(array_keys($itemClass::fields()), ['price']));
    $itemKeys = array_merge(['id', 'code', 'title', 'type', 'locations'], $publicFields, ['thumb_url', 'created_at', 'updated_at']);

    $this->getJson("{$base}/types")->assertOk()->assertJsonPath('meta.per_page', 20);
    $this->assertSame($typeKeys, array_keys($this->getJson("{$base}/types")->json('data.0')));
    $this->assertSame($typeKeys, array_keys($this->getJson("{$base}/types/{$type->id}")->assertOk()->json('data')));
    $this->assertSame($itemKeys, array_keys($this->getJson("{$base}/items")->assertOk()->json('data.0')));

    $this->assertSame($itemKeys, array_keys($this->getJson("{$base}/items/{$item->id}")->assertOk()
      ->assertJsonPath('data.code', $item->inventoryCode())
      ->assertJsonPath('data.type', ['id' => $type->id, 'code' => $type->inventoryCode(), 'title' => 'Sample Type'])
      ->json('data')));
  }

  public function test_only_an_inventory_key_sees_prices()
  {
    $item = ComponentItem::factory()->create(['price' => 4321.5]);
    $key = function (array $scopes) {
      return ApiKey::issue(PortalApp::create(['name' => 'A', 'status' => PortalApp::STATUS_ACTIVE, 'scopes' => $scopes]))[1];
    };
    $urls = ['/api/inventory/v1/components/items', "/api/inventory/v1/components/items/{$item->id}"];

    foreach ([[], ['X-API-KEY' => 'wrong'], ['X-API-KEY' => $key(['email'])]] as $headers) {
      foreach ($urls as $url) {
        $this->flushHeaders()->getJson($url, $headers)->assertOk()->assertDontSee('4321.50')->assertDontSee('price');
      }
    }

    $headers = ['X-API-KEY' => $key(['inventory'])];
    $this->getJson($urls[0], $headers)->assertJsonPath('data.0.price', '4321.50');
    $this->getJson($urls[1], $headers)->assertJsonPath('data.price', '4321.50');
  }

  public function test_items_can_be_searched_within_a_type()
  {
    [$a, $b] = ComponentType::factory()->count(2)->create();
    ComponentItem::factory()->create(['title' => 'Arduino Uno', 'type_id' => $a->id]);
    ComponentItem::factory()->create(['title' => 'Arduino Mega', 'type_id' => $b->id]);

    $this->getJson("/api/inventory/v1/components/items?search=arduino&type={$a->id}")
      ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Arduino Uno');
  }

  public function test_types_can_be_searched_and_page_links_keep_the_query()
  {
    ComponentType::factory()->count(21)->create(['title' => 'Sensor']);
    ComponentType::factory()->create(['title' => 'Board', 'subtitle' => null, 'description' => null]);

    $this->getJson('/api/inventory/v1/components/types?search=sensor')
      ->assertOk()->assertJsonPath('meta.total', 21)
      ->assertJsonPath('links.next', url('api/inventory/v1/components/types') . '?search=sensor&page=2');
  }

  public function test_a_missing_item_is_json_404_without_an_accept_header()
  {
    $this->get('/api/inventory/v1/components/items/999999')
      ->assertNotFound()->assertHeader('Content-Type', 'application/json');
    $this->get('/api/inventory/v1/machines/items')
      ->assertNotFound()->assertHeader('Content-Type', 'application/json');
  }

  public function test_an_array_search_value_is_rejected_with_422()
  {
    $this->get('/api/inventory/v1/components/items?search[]=a')
      ->assertStatus(422)->assertJsonValidationErrors('search');
    $this->get('/api/inventory/v1/components/types?search[]=a')->assertStatus(422);
    $this->get('/api/inventory/v1/components/items?type=abc')->assertStatus(422);
  }

  public function test_a_missing_record_on_a_web_page_still_redirects()
  {
    $this->get('/inventory/components/item/999999')->assertRedirect();
  }
}
