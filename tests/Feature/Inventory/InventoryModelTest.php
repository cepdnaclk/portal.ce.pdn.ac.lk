<?php

namespace Tests\Feature\Inventory;

use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use App\Domains\Inventory\Models\ConsumableItem;
use App\Domains\Inventory\Models\ConsumableType;
use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\EquipmentType;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class InventoryModelTest extends TestCase
{
  public function test_codes_and_titles_follow_the_tree()
  {
    $root = EquipmentType::factory()->create(['id' => 10, 'title' => 'Tools']);
    $child = EquipmentType::factory()->create(['id' => 11, 'title' => 'Hand Tools', 'parent_id' => 10]);
    $item = EquipmentItem::factory()->create(['id' => 1001, 'type_id' => 11]);

    $this->assertSame('EQ/11/1001', $item->inventoryCode());
    $this->assertSame('Tools > Hand Tools', $child->fullTitle());
    $this->assertSame([10 => 'Tools', 11 => 'Tools > Hand Tools'], EquipmentType::fullTitleList());
    $this->assertEqualsCanonicalizing([10, 11], $root->selfAndDescendantIds());
  }

  public function test_a_parent_cycle_does_not_loop_forever()
  {
    $a = ComponentType::factory()->create();
    $b = ComponentType::factory()->create(['parent_id' => $a->id]);
    DB::table('component_types')->where('id', $a->id)->update(['parent_id' => $b->id]);

    $this->assertIsString($a->fresh()->fullTitle());
    $this->assertIsString($a->fresh()->thumbUrl());
    $this->assertCount(2, $a->fresh()->selfAndDescendantIds());
    $this->assertCount(2, ComponentType::fullTitleList());
  }

  public function test_a_shared_image_survives_until_its_last_user_is_deleted()
  {
    Storage::fake('public');
    $path = ConsumableItem::storeThumb(UploadedFile::fake()->image('r.jpg', 800, 600));
    $first = ConsumableItem::factory()->create(['thumb' => $path]);
    $second = ConsumableItem::factory()->create(['thumb' => $path]);

    $this->assertStringStartsWith('inventory/consumable_items/', $path);
    $this->assertSame([360, 360], array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2));

    $first->delete();
    Storage::disk('public')->assertExists($path);
    $second->delete();
    Storage::disk('public')->assertMissing($path);
  }

  public function test_replacing_an_image_deletes_the_old_file()
  {
    Storage::fake('public');
    $old = ComponentType::storeThumb(UploadedFile::fake()->image('a.png'));
    $new = ComponentType::storeThumb(UploadedFile::fake()->image('b.png'));
    $type = ComponentType::factory()->create(['thumb' => $old]);

    $type->update(['title' => 'Renamed']);
    Storage::disk('public')->assertExists($old);

    $type->update(['thumb' => $new]);
    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists($new);
  }

  public function test_thumb_url_falls_back_to_type_then_ancestor_then_placeholder()
  {
    $root = ConsumableType::factory()->create();
    $child = ConsumableType::factory()->create(['parent_id' => $root->id]);
    $item = ConsumableItem::factory()->create(['type_id' => $child->id]);
    $placeholder = asset(config('constants.frontend.dummy_thumb'));

    $this->assertSame($placeholder, $item->fresh()->thumbUrl());

    $root->update(['thumb' => 'inventory/consumable_types/root.jpg']);
    $this->assertSame(asset('storage/inventory/consumable_types/root.jpg'), $item->fresh()->thumbUrl());

    $child->update(['thumb' => 'inventory/consumable_types/child.jpg']);
    $this->assertSame(asset('storage/inventory/consumable_types/child.jpg'), $item->fresh()->thumbUrl());

    $item->update(['thumb' => 'inventory/consumable_items/item.jpg']);
    $this->assertSame(asset('storage/inventory/consumable_items/item.jpg'), $item->fresh()->thumbUrl());
  }

  public function test_changes_are_recorded_in_the_activity_log()
  {
    $item = ComponentItem::factory()->create(['title' => 'Before', 'quantity' => 5]);
    $item->update(['title' => 'After']);
    $log = Activity::forSubject($item)->latest('id')->first();

    $this->assertSame('updated', $log->description);
    // MySQL does not keep the order of JSON keys
    $this->assertEquals(['attributes' => ['title' => 'After'], 'old' => ['title' => 'Before']], $log->changes()->toArray());
  }

  public function test_a_type_with_items_cannot_be_deleted_in_the_database()
  {
    $item = ComponentItem::factory()->create();
    $this->assertTrue($item->type->isInUse());

    $this->expectException(QueryException::class);
    $item->type->delete();
  }

  public function test_search_matches_title_and_text_fields()
  {
    $type = ComponentType::factory()->create();
    $byTitle = ComponentItem::factory()->create(['title' => 'Arduino Uno', 'type_id' => $type->id]);
    $byField = ComponentItem::factory()->create(['brand' => 'Arduino', 'type_id' => $type->id]);
    ComponentItem::factory()->create(['title' => 'Resistor', 'type_id' => $type->id]);
    ComponentItem::factory()->create(['title' => 'Arduino Mega']);

    $ids = ComponentItem::where('type_id', $type->id)->search('arduino')->pluck('id')->all();

    $this->assertEqualsCanonicalizing([$byTitle->id, $byField->id], $ids);
  }

  public function test_search_matches_all_words_in_any_order_and_escapes_wildcards()
  {
    foreach (['10k Resistor', '50% off', '50 off', 'a_b', 'AXB', 'wow!'] as $title) {
      ComponentItem::factory()->create(['title' => $title, 'brand' => null, 'productCode' => null, 'description' => null, 'specifications' => null]);
    }
    $find = function (string $term) {
      return ComponentItem::search($term)->orderBy('id')->pluck('title')->all();
    };

    $this->assertSame(['10k Resistor'], $find('resistor 10k'));
    $this->assertSame([], $find('resistor 22k'));
    $this->assertSame(['50% off'], $find('50%'));
    $this->assertSame(['a_b'], $find('a_b'));
    $this->assertSame(['wow!'], $find('wow!'));
  }

  public function test_fields_differ_by_kind_and_are_fillable()
  {
    $expected = [
      'components' => ['brand', 'productCode', 'description', 'specifications', 'datasheet', 'quantity', 'price'],
      'consumables' => ['formFactor', 'specifications', 'datasheetURL', 'quantity', 'price'],
      'equipment' => ['brand', 'productCode', 'description', 'specifications', 'instructions', 'isElectrical', 'powerRating', 'width', 'length', 'height', 'weight', 'quantity', 'price'],
    ];

    foreach ($expected as $kind => $names) {
      $class = InventoryKind::get($kind)['item'];

      $this->assertSame($names, array_keys($class::fields()));
      $this->assertSame(array_merge(['title', 'type_id', 'thumb'], $names), (new $class)->getFillable());
      $this->assertTrue(\Schema::hasColumns((new $class)->getTable(), $names));
    }

    $this->expectException(NotFoundHttpException::class);
    InventoryKind::get('machines');
  }

  public function test_a_thumbnail_is_turned_the_way_the_photo_was_taken()
  {
    Storage::fake('public');

    // Left half red, right half blue, tagged "rotate 90 degrees clockwise to view"
    $image = imagecreatetruecolor(400, 200);
    imagefilledrectangle($image, 0, 0, 199, 199, imagecolorallocate($image, 255, 0, 0));
    imagefilledrectangle($image, 200, 0, 399, 199, imagecolorallocate($image, 0, 0, 255));
    ob_start();
    imagejpeg($image);
    $jpeg = ob_get_clean();
    $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
    $photo = UploadedFile::fake()->createWithContent('photo.jpg',
      substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2));

    $thumb = imagecreatefromstring(Storage::disk('public')->get(ComponentItem::storeThumb($photo)));

    // Turned upright, red is on top and blue below
    $this->assertGreaterThan(200, imagecolorat($thumb, 180, 40) >> 16 & 0xFF);
    $this->assertGreaterThan(200, imagecolorat($thumb, 180, 320) & 0xFF);
  }
}
