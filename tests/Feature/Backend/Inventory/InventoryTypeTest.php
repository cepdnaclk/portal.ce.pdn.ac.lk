<?php

namespace Tests\Feature\Backend\Inventory;

use App\Domains\Auth\Models\User;
use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\ComponentType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryTypeTest extends TestCase
{
  public static function kinds(): array
  {
    return [['components'], ['consumables'], ['equipment']];
  }

  /** @dataProvider kinds */
  public function test_a_manager_can_create_a_type_with_an_image(string $kind)
  {
    Storage::fake('public');
    $this->loginAsInventoryManager();
    $class = InventoryKind::get($kind)['type'];

    $this->post("/dashboard/inventory/{$kind}/types", [
      'title' => 'Sample Type',
      'thumb' => UploadedFile::fake()->image('t.png', 500, 400),
    ])->assertRedirect(route('dashboard.inventory.types.index', $kind));

    Storage::disk('public')->assertExists($class::firstWhere('title', 'Sample Type')->thumb);
  }

  /** @dataProvider kinds */
  public function test_all_type_pages_load(string $kind)
  {
    $this->loginAsInventoryManager();
    $class = InventoryKind::get($kind)['type'];
    $parent = $class::factory()->create(['title' => 'Parent Type']);
    $type = $class::factory()->create(['title' => 'Child Type', 'parent_id' => $parent->id]);
    $base = "/dashboard/inventory/{$kind}/types";

    $this->get('/dashboard/inventory')->assertOk()->assertSee("dashboard/inventory/{$kind}/items");
    $this->get($base)->assertOk()->assertSee('Child Type')->assertSee($type->inventoryCode());
    $this->get("{$base}/create")->assertOk()->assertSee('Parent Type &gt; Child Type', false);
    $this->get("{$base}/{$type->id}")->assertOk()->assertSee($type->inventoryCode())->assertSee('Parent Type');
    $this->get("{$base}/edit/{$parent->id}")->assertOk()->assertDontSee('Parent Type &gt; Child Type', false);
    $this->get("{$base}/delete/{$type->id}")->assertOk()->assertSee('btn-danger', false);
  }

  /** @dataProvider kinds */
  public function test_a_manager_can_update_and_delete_a_type(string $kind)
  {
    $this->loginAsInventoryManager();
    $class = InventoryKind::get($kind)['type'];
    $type = $class::factory()->create();
    $url = "/dashboard/inventory/{$kind}/types/{$type->id}";

    $this->put($url, ['title' => 'Renamed'])->assertSessionHasNoErrors()->assertSessionHas('Success');
    $this->assertSame('Renamed', $type->fresh()->title);

    $this->delete($url)->assertRedirect(route('dashboard.inventory.types.index', $kind));
    $this->assertNull($class::find($type->id));
  }

  public function test_a_type_cannot_be_moved_under_itself_or_a_descendant()
  {
    $this->loginAsInventoryManager();
    $a = ComponentType::factory()->create();
    $b = ComponentType::factory()->create(['parent_id' => $a->id]);

    foreach ([$a->id, $b->id] as $parentId) {
      $this->put("/dashboard/inventory/components/types/{$a->id}", ['title' => 'A', 'parent_id' => $parentId])
        ->assertSessionHasErrors('parent_id');
    }
  }

  public function test_updating_without_a_file_keeps_the_image()
  {
    $this->loginAsInventoryManager();
    $type = ComponentType::factory()->create(['thumb' => 'inventory/component_types/keep.jpg']);

    $this->put("/dashboard/inventory/components/types/{$type->id}", ['title' => 'Renamed'])
      ->assertSessionHasNoErrors();

    $this->assertSame('Renamed', $type->fresh()->title);
    $this->assertSame('inventory/component_types/keep.jpg', $type->fresh()->thumb);
  }

  /** @dataProvider kinds */
  public function test_a_type_in_use_is_not_deleted(string $kind)
  {
    $this->loginAsInventoryManager();
    ['type' => $typeClass, 'item' => $itemClass] = InventoryKind::get($kind);

    $withItem = $typeClass::factory()->create();
    $itemClass::factory()->create(['title' => 'Blocking Item', 'type_id' => $withItem->id]);
    $withChild = $typeClass::factory()->create();
    $typeClass::factory()->create(['title' => 'Blocking Child', 'parent_id' => $withChild->id]);

    foreach ([[$withItem, 'Blocking Item'], [$withChild, 'Blocking Child']] as [$type, $blocker]) {
      $base = "/dashboard/inventory/{$kind}/types";

      $this->get("{$base}/delete/{$type->id}")->assertOk()->assertSee($blocker)->assertDontSee('value="Delete"', false);
      $this->delete("{$base}/{$type->id}")
        ->assertRedirect(route('dashboard.inventory.types.index', $kind))
        ->assertSessionHasErrors();
      $this->assertNotNull($type->fresh());
    }
  }

  public function test_an_svg_upload_is_rejected()
  {
    Storage::fake('public');
    $this->loginAsInventoryManager();

    $this->post('/dashboard/inventory/components/types', [
      'title' => 'Vector',
      'thumb' => UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml'),
    ])->assertSessionHasErrors('thumb');

    $this->assertDatabaseMissing('component_types', ['title' => 'Vector']);
  }

  public function test_a_viewer_can_list_but_not_create()
  {
    $user = User::factory()->user()->create();
    $user->givePermissionTo('user.access.inventory.viewer');
    $this->actingAs($user);
    $type = ComponentType::factory()->create();

    $this->get('/dashboard/inventory/components/types')->assertOk()
      ->assertDontSee("types/edit/{$type->id}")->assertDontSee("types/delete/{$type->id}");
    $this->get('/dashboard/inventory/components/types/create')->assertRedirect();
    $this->post('/dashboard/inventory/components/types', ['title' => 'Nope'])->assertRedirect();
    $this->assertDatabaseMissing('component_types', ['title' => 'Nope']);
  }

  public function test_a_user_without_permission_is_redirected()
  {
    $this->actingAs(User::factory()->user()->create());

    $this->get('/dashboard/inventory')->assertRedirect();
    $this->get('/dashboard/inventory/components/types')->assertRedirect();
  }

  public function test_an_unknown_kind_returns_404()
  {
    $this->loginAsInventoryManager();

    $this->get('/dashboard/inventory/machines/types')->assertNotFound();
  }
}
