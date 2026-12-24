<?php

namespace Tests\Feature\API;

use App\Domains\Email\Models\ApiKey;
use App\Domains\Email\Models\PortalApp;
use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\InventoryLocation;
use Tests\TestCase;

class InventoryLocationApiTest extends TestCase
{
  /** Sends the next requests with a valid key. */
  private function withKey()
  {
    $app = PortalApp::create(['name' => 'Inventory App', 'status' => PortalApp::STATUS_ACTIVE, 'scopes' => ['inventory']]);

    return $this->withHeaders(['X-API-KEY' => ApiKey::issue($app)[1]]);
  }

  private function labRack(): array
  {
    $room = InventoryLocation::factory()->create(['title' => 'Lab']);
    $rack = InventoryLocation::factory()->create(['title' => 'Rack', 'parent_id' => $room->id]);

    return [$room, $rack];
  }

  public function test_a_location_lists_the_items_below_it_without_prices()
  {
    [$room, $rack] = $this->labRack();
    $item = EquipmentItem::factory()->create(['price' => 4321.5]);
    $item->locations()->attach($rack);

    $this->getJson("/api/inventory/v1/locations/{$room->id}")->assertOk()
      ->assertJsonPath('data.items', [[
        'kind' => 'equipment', 'id' => $item->id, 'code' => $item->inventoryCode(), 'title' => $item->title,
        'locations' => [['id' => $rack->id, 'title' => 'Rack', 'path' => 'Lab > Rack']],
      ]])
      ->assertDontSee('4321.5');
  }

  public function test_locations_are_listed_with_paths()
  {
    [$room, $rack] = $this->labRack();
    $keys = ['id', 'title', 'path', 'parent_id', 'created_at', 'updated_at'];

    $response = $this->getJson('/api/inventory/v1/locations')->assertOk()
      ->assertJsonPath('meta.per_page', 20)
      ->assertJsonPath('data.1.path', 'Lab > Rack')
      ->assertJsonPath('data.1.parent_id', $room->id);

    $this->assertSame($keys, array_keys($response->json('data.0')));
    $this->assertSame(
      array_merge($keys, ['items']),
      array_keys($this->getJson("/api/inventory/v1/locations/{$rack->id}")->assertOk()->json('data'))
    );
  }

  public function test_a_missing_location_is_json_404()
  {
    $this->get('/api/inventory/v1/locations/999')
      ->assertNotFound()->assertHeader('Content-Type', 'application/json');
  }

  public function test_items_show_their_locations()
  {
    [, $rack] = $this->labRack();
    $item = ComponentItem::factory()->create();
    $item->locations()->attach($rack);
    $expected = [['id' => $rack->id, 'title' => 'Rack', 'path' => 'Lab > Rack']];

    $this->getJson('/api/inventory/v1/components/items')->assertOk()->assertJsonPath('data.0.locations', $expected);
    $this->getJson("/api/inventory/v1/components/items/{$item->id}")->assertOk()->assertJsonPath('data.locations', $expected);
  }

  public function test_a_put_without_locations_keeps_them_and_an_empty_list_clears_them()
  {
    [$room, $rack] = $this->labRack();
    $type = ComponentType::factory()->create();
    $data = ['title' => 'Sensor', 'type_id' => $type->id];
    $this->withKey();

    $id = $this->postJson('/api/inventory/v1/components/items', $data + ['locations' => [$room->id]])
      ->assertStatus(201)->assertJsonPath('data.locations.0.path', 'Lab')->json('data.id');
    $url = "/api/inventory/v1/components/items/{$id}";

    $this->putJson($url, $data)->assertOk()->assertJsonPath('data.locations.0.path', 'Lab');
    $this->putJson($url, $data + ['locations' => [$rack->id]])->assertOk()
      ->assertJsonCount(1, 'data.locations')->assertJsonPath('data.locations.0.path', 'Lab > Rack');
    $this->putJson($url, $data + ['locations' => []])->assertOk()->assertJsonPath('data.locations', []);

    $this->assertCount(0, ComponentItem::find($id)->locations);
  }

  public function test_an_unknown_location_id_returns_422()
  {
    $type = ComponentType::factory()->create();

    $this->withKey()
      ->postJson('/api/inventory/v1/components/items', ['title' => 'Lost', 'type_id' => $type->id, 'locations' => [999]])
      ->assertStatus(422)->assertJsonValidationErrors('locations.0');

    $this->assertDatabaseMissing('component_items', ['title' => 'Lost']);
  }
}
