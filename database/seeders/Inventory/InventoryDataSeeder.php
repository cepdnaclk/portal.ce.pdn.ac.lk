<?php

namespace Database\Seeders\Inventory;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Inserts rows through the query builder, so the IDs inside inventory codes are kept.
 * Subclasses define TABLE and $data.
 */
abstract class InventoryDataSeeder extends Seeder
{
  protected $data = [];

  public function run()
  {
    DB::transaction(function () {
      foreach ($this->data as $row) {
        if (isset($row['thumb'])) {
          // Keep the path only if the image was copied to the public disk
          $path = 'inventory/' . static::TABLE . '/' . $row['thumb'];
          $row['thumb'] = Storage::disk('public')->exists($path) ? $path : null;
        }

        DB::table(static::TABLE)->insert($row + ['created_at' => now(), 'updated_at' => now()]);
      }
    });
  }
}
