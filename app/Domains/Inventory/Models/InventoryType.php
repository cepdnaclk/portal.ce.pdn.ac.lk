<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Inventory\Models\Traits\HasThumbnail;
use App\Domains\Inventory\Models\Traits\HasTree;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A category in the inventory tree. Subclasses define CODE_PREFIX and ITEM.
 */
abstract class InventoryType extends Model
{
  use HasFactory,
    HasThumbnail,
    HasTree,
    LogsActivity;

  protected $fillable = ['parent_id', 'title', 'subtitle', 'description', 'thumb'];

  protected $casts = ['parent_id' => 'integer'];

  public function getActivitylogOptions(): LogOptions
  {
    return LogOptions::defaults()->logFillable()->logOnlyDirty();
  }

  public function items()
  {
    return $this->hasMany(static::ITEM, 'type_id');
  }

  public function inventoryCode(): string
  {
    return sprintf('%s/%02d', static::CODE_PREFIX, $this->id);
  }

  public function isInUse(): bool
  {
    return $this->children()->exists() || $this->items()->exists();
  }

  public function thumbUrl(): string
  {
    $thumb = $this->thumb
      ?: optional($this->ancestors()->reverse()->firstWhere('thumb', '!=', null))->thumb;

    return asset($thumb ? 'storage/' . $thumb : config('constants.frontend.dummy_thumb'));
  }
}