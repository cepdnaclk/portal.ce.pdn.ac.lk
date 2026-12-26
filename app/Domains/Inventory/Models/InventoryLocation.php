<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\Traits\HasTree;
use Database\Factories\InventoryLocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A storage place (room > rack > drawer) that holds items of any kind.
 */
class InventoryLocation extends Model
{
  use HasFactory,
    HasTree,
    LogsActivity;

  protected $fillable = ['title', 'parent_id'];

  protected $casts = ['parent_id' => 'integer'];

  public function getActivitylogOptions(): LogOptions
  {
    return LogOptions::defaults()->logFillable()->logOnlyDirty();
  }

  public function isInUse(): bool
  {
    return $this->children()->exists()
      || DB::table('inventory_item_locations')->where('location_id', $this->id)->exists();
  }

  /**
   * kind => items here or in any sub-location. Empty kinds are left out.
   */
  public function itemsByKind(): array
  {
    $ids = $this->selfAndDescendantIds();
    $found = [];

    foreach (InventoryKind::KINDS as $kind => $classes) {
      $items = $classes['item']::whereHas('locations', function ($query) use ($ids) {
        $query->whereIn('inventory_locations.id', $ids);
      })->with(['type', 'locations.parent.parent'])->orderBy('id')->get();

      if ($items->isNotEmpty()) {
        $found[$kind] = $items;
      }
    }

    return $found;
  }

  protected static function newFactory()
  {
    return InventoryLocationFactory::new();
  }
}
