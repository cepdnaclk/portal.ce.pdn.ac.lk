<?php

namespace Tests\Feature\Inventory;

use App\Domains\Inventory\Models\EquipmentItem;
use App\Domains\Inventory\Models\EquipmentType;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeedInventoryCommandTest extends TestCase
{
  public function test_it_copies_images_and_seeds()
  {
    Storage::fake('public');
    $images = storage_path('framework/testing/inventory_img');
    File::ensureDirectoryExists("{$images}/equipment_types");
    File::put("{$images}/equipment_types/1656746788.jpg", 'x');
    File::put("{$images}/equipment_types/notes.txt", 'x');

    $this->artisan('inventory:seed', ['--images' => $images])->assertExitCode(0);

    $this->assertSame(144, EquipmentItem::count());
    $this->assertSame('inventory/equipment_types/1656746788.jpg', EquipmentType::find(11)->thumb);
    Storage::disk('public')->assertMissing('inventory/equipment_types/notes.txt');

    File::deleteDirectory($images);
  }

  public function test_it_fails_without_copying_when_the_inventory_is_not_empty()
  {
    Storage::fake('public');
    $images = storage_path('framework/testing/inventory_img');
    File::ensureDirectoryExists("{$images}/equipment_types");
    File::put("{$images}/equipment_types/1656746788.jpg", 'x');
    EquipmentType::factory()->create();

    $this->artisan('inventory:seed', ['--images' => $images])->assertExitCode(1);

    Storage::disk('public')->assertMissing('inventory/equipment_types/1656746788.jpg');

    File::deleteDirectory($images);
  }

  public function test_it_fails_on_a_missing_images_folder_before_seeding()
  {
    $this->artisan('inventory:seed', ['--images' => '/no/such/folder'])->assertExitCode(1);

    $this->assertSame(0, EquipmentItem::count());
  }
}
