<?php

namespace App\Console\Commands;

use App\Domains\Inventory\InventoryKind;
use Database\Seeders\Inventory\InventorySeeder;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SeedInventory extends Command
{
  use ConfirmableTrait;

  /**
   * The name and signature of the console command.
   *
   * @var string
   */
  protected $signature = 'inventory:seed
    {--images= : The old public/img folder, to copy item and type images from}
    {--force : Run in production without asking}';

  /**
   * The console command description.
   *
   * @var string
   */
  protected $description = 'Load the sample inventory from the old system';

  /**
   * Execute the console command.
   *
   * @return int
   */
  public function handle()
  {
    $images = $this->option('images');

    if ($images !== null && ! File::isDirectory($images)) {
      $this->error("Images folder not found: {$images}");

      return 1;
    }

    if (! $this->confirmToProceed()) {
      return 1;
    }

    if (! InventorySeeder::isEmpty()) {
      $this->error(InventorySeeder::NOT_EMPTY);

      return 1;
    }

    // Images first: the seeder keeps a path only when the file is already there
    if ($images !== null) {
      $this->copyImages($images);
    }

    // All or nothing, because a half seeded inventory cannot be seeded again
    DB::transaction(function () {
      $this->call('db:seed', ['--class' => InventorySeeder::class, '--force' => true]);
    });

    return 0;
  }

  private function copyImages(string $images): void
  {
    $copied = 0;

    foreach (InventoryKind::KINDS as $kind) {
      foreach ([$kind['type'], $kind['item']] as $class) {
        $table = (new $class)->getTable();

        if (! File::isDirectory("{$images}/{$table}")) {
          continue;
        }

        foreach (File::files("{$images}/{$table}") as $file) {
          if (in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'gif'])) {
            Storage::disk('public')->putFileAs("inventory/{$table}", $file->getPathname(), $file->getFilename());
            $copied++;
          }
        }
      }
    }

    $this->info("Copied {$copied} images.");
  }
}
