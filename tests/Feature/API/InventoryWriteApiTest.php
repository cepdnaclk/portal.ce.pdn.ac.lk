<?php

namespace Tests\Feature\API;

use App\Domains\Auth\Models\User;
use App\Domains\Email\Models\ApiKey;
use App\Domains\Email\Models\PortalApp;
use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Writes use the App Management API keys, sent as X-API-KEY.
 */
class InventoryWriteApiTest extends TestCase
{
  public static function kinds(): array
  {
    return [['components'], ['consumables'], ['equipment']];
  }

  /** @return array [ApiKey, plain key] */
  private function key(?\DateTimeInterface $expiresAt = null): array
  {
    return ApiKey::issue(PortalApp::create(['name' => 'Inventory App', 'status' => PortalApp::STATUS_ACTIVE, 'scopes' => ['inventory']]), $expiresAt);
  }

  /** Sends the next requests with a valid key. */
  private function withKey()
  {
    return $this->withHeaders(['X-API-KEY' => $this->key()[1]]);
  }

  /** @dataProvider kinds */
  public function test_an_editor_can_create_update_and_delete(string $kind)
  {
    ['type' => $typeClass, 'item' => $itemClass] = InventoryKind::get($kind);
    $base = "/api/inventory/v1/{$kind}";
    $this->withKey();

    $typeId = $this->post("{$base}/types", ['title' => 'New Type'])
      ->assertStatus(201)->assertJsonPath('data.title', 'New Type')->json('data.id');

    $this->put("{$base}/types/{$typeId}", ['title' => 'Renamed Type'])
      ->assertOk()->assertJsonPath('data.title', 'Renamed Type');

    $itemId = $this->post("{$base}/items", ['title' => 'New Item', 'type_id' => $typeId, 'specifications' => 'Spec', 'quantity' => 3])
      ->assertStatus(201)->assertJsonPath('data.specifications', 'Spec')->json('data.id');

    $this->put("{$base}/items/{$itemId}", ['title' => 'Renamed Item', 'type_id' => $typeId])
      ->assertOk()->assertJsonPath('data.title', 'Renamed Item')
      // PUT replaces: what is not sent is cleared
      ->assertJsonPath('data.specifications', null)->assertJsonPath('data.quantity', null);

    $this->delete("{$base}/items/{$itemId}")->assertNoContent();
    $this->delete("{$base}/types/{$typeId}")->assertNoContent();
    $this->assertNull($itemClass::find($itemId));
    $this->assertNull($typeClass::find($typeId));
  }

  public function test_a_new_equipment_item_reports_its_database_defaults()
  {
    $type = InventoryKind::get('equipment')['type']::factory()->create();

    $this->withKey()
      ->postJson('/api/inventory/v1/equipment/items', ['title' => 'Drill', 'type_id' => $type->id])
      ->assertStatus(201)->assertJsonPath('data.isElectrical', false)->assertJsonPath('data.quantity', 0);
  }

  public function test_every_write_needs_an_api_key()
  {
    $item = ComponentItem::factory()->create(['title' => 'Untouched']);
    $base = '/api/inventory/v1/components';
    $requests = [
      ['post', "{$base}/types"],
      ['put', "{$base}/types/{$item->type_id}"],
      ['delete', "{$base}/types/{$item->type_id}"],
      ['post', "{$base}/items"],
      ['put', "{$base}/items/{$item->id}"],
      ['delete', "{$base}/items/{$item->id}"],
    ];

    foreach ($requests as [$method, $url]) {
      $this->{$method}($url)->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
    }

    // A signed in user's token is not a key
    $token = User::factory()->user()->create()->createToken('t')->plainTextToken;
    $this->post("{$base}/types", ['title' => 'X'], ['Authorization' => "Bearer {$token}"])->assertUnauthorized();

    $this->assertSame('Untouched', $item->fresh()->title);
    $this->assertDatabaseMissing('component_types', ['title' => 'X']);
  }

  public function test_wrong_revoked_and_expired_keys_are_refused()
  {
    [$revoked, $revokedPlain] = $this->key();
    $revoked->forceFill(['revoked_at' => now()])->save();
    [, $expiredPlain] = $this->key(now()->subDay());
    [$disabled, $disabledPlain] = $this->key();
    $disabled->portalApp->update(['status' => 'revoked']);

    foreach (['wrong', $revokedPlain, $expiredPlain, $disabledPlain] as $plain) {
      $this->postJson('/api/inventory/v1/components/types', ['title' => 'X'], ['X-API-KEY' => $plain])
        ->assertUnauthorized();
    }

    $this->assertDatabaseMissing('component_types', ['title' => 'X']);
  }

  public function test_deleting_a_type_in_use_returns_409()
  {
    $item = ComponentItem::factory()->create();

    $this->withKey()->delete("/api/inventory/v1/components/types/{$item->type_id}")
      ->assertStatus(409)->assertJsonStructure(['message']);
    $this->assertNotNull($item->type->fresh());
  }

  public function test_invalid_data_returns_422()
  {
    $type = ComponentType::factory()->create();
    $this->withKey();

    $this->post('/api/inventory/v1/components/types', [])->assertStatus(422)->assertJsonValidationErrors('title');
    $this->put("/api/inventory/v1/components/types/{$type->id}", ['title' => 'A', 'parent_id' => $type->id])
      ->assertStatus(422)->assertJsonValidationErrors('parent_id');
    $this->post('/api/inventory/v1/components/items', ['title' => 'A', 'type_id' => 999999, 'quantity' => -1])
      ->assertStatus(422)->assertJsonValidationErrors(['type_id', 'quantity']);
  }

  // The string columns are VARCHAR(191). SQLite does not enforce it, so validation must.
  public function test_text_longer_than_the_column_is_rejected()
  {
    $long = str_repeat('a', 192);
    $type = ComponentType::factory()->create();

    $this->withKey()->postJson('/api/inventory/v1/components/items',
      ['title' => $long, 'type_id' => $type->id, 'brand' => $long, 'productCode' => $long])
      ->assertStatus(422)->assertJsonValidationErrors(['title', 'brand', 'productCode']);

    $this->withKey()->postJson('/api/inventory/v1/components/types', ['title' => $long, 'subtitle' => $long])
      ->assertStatus(422)->assertJsonValidationErrors(['title', 'subtitle']);

    $rules = (new \App\Http\Requests\Inventory\LocationRequest())->rules();
    $this->assertContains('max:191', $rules['title']);
  }

  public function test_an_image_over_2048_pixels_is_rejected()
  {
    Storage::fake('public');
    $this->withKey();
    $post = function (int $width, int $height) {
      return $this->post('/api/inventory/v1/components/types',
        ['title' => "{$width}x{$height}", 'thumb' => UploadedFile::fake()->image('a.png', $width, $height)]);
    };

    $post(2049, 100)->assertStatus(422)->assertJsonValidationErrors('thumb');
    $post(100, 2049)->assertStatus(422)->assertJsonValidationErrors('thumb');
    $post(2048, 2048)->assertStatus(201);
  }

  public function test_an_image_can_be_replaced_with_method_spoofing()
  {
    Storage::fake('public');
    $old = ComponentItem::storeThumb(UploadedFile::fake()->image('a.png'));
    $item = ComponentItem::factory()->create(['thumb' => $old]);
    $url = "/api/inventory/v1/components/items/{$item->id}";
    $data = ['title' => $item->title, 'type_id' => $item->type_id];
    $this->withKey();

    $this->put($url, $data)->assertOk();
    $this->assertSame($old, $item->fresh()->thumb);

    $this->post($url, $data + ['_method' => 'PUT', 'thumb' => UploadedFile::fake()->image('b.png')])->assertOk();
    $this->assertNotSame($old, $item->fresh()->thumb);
    Storage::disk('public')->assertExists($item->fresh()->thumb);
    Storage::disk('public')->assertMissing($old);
  }

  public function test_a_zero_filter_is_applied()
  {
    ComponentItem::factory()->create(['title' => 'Resistor']);

    foreach (['items?type=0', 'items?search=0', 'types?search=0'] as $query) {
      ComponentType::query()->update(['title' => 'Parts', 'subtitle' => null, 'description' => null]);
      ComponentItem::query()->update(['brand' => null, 'productCode' => null, 'description' => null, 'specifications' => null]);

      $this->getJson("/api/inventory/v1/components/{$query}")->assertOk()->assertJsonCount(0, 'data');
    }
  }

  public function test_type_search_matches_wildcards_literally()
  {
    ComponentType::factory()->create(['title' => 'axb', 'subtitle' => null, 'description' => null]);
    ComponentType::factory()->create(['title' => 'a_b 5%', 'subtitle' => null, 'description' => null]);

    foreach (['%', 'a_b'] as $term) {
      $this->getJson('/api/inventory/v1/components/types?search=' . urlencode($term))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'a_b 5%');
    }
  }

  public function test_an_unchanged_imported_datasheet_does_not_block_an_update()
  {
    $item = ComponentItem::factory()->create(['datasheet' => 'www.ti.com/x.pdf']);
    $url = "/api/inventory/v1/components/items/{$item->id}";
    $data = ['title' => 'New', 'type_id' => $item->type_id, 'datasheet' => 'www.ti.com/x.pdf'];

    $this->withKey()->putJson($url, $data)->assertOk();
    $this->withKey()->putJson($url, ['datasheet' => 'www.other.com'] + $data)
      ->assertStatus(422)->assertJsonValidationErrors('datasheet');
  }
}
