<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Inventory\Models\Traits\HasThumbnail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A category in the inventory tree. Subclasses define CODE_PREFIX and ITEM.
 */
abstract class InventoryType extends Model
{
  use HasFactory,
    HasThumbnail,
    LogsActivity;

  protected $fillable = ['parent_id', 'title', 'subtitle', 'description', 'thumb'];

  protected $casts = ['parent_id' => 'integer'];

  public function getActivitylogOptions(): LogOptions
  {
    return LogOptions::defaults()->logFillable()->logOnlyDirty();
  }

  public function parent()
  {
    return $this->belongsTo(static::class, 'parent_id');
  }

  public function children()
  {
    return $this->hasMany(static::class, 'parent_id');
  }

  public function items()
  {
    return $this->hasMany(static::ITEM, 'type_id');
  }

  /**
   * Root first, without self. Stops on a repeated ID, so damaged data cannot loop.
   */
  public function ancestors(): Collection
  {
    $ancestors = collect();
    $visited = [$this->id => true];
    $node = $this;

    while (($node = $node->parent) && ! isset($visited[$node->id])) {
      $visited[$node->id] = true;
      $ancestors->prepend($node);
    }

    return $ancestors;
  }

  public function selfAndDescendantIds(): array
  {
    $childIds = static::query()->pluck('parent_id', 'id')
      ->filter()
      ->mapToGroups(function ($parentId, $id) {
        return [$parentId => $id];
      });

    $ids = [$this->id => $this->id];
    $queue = [$this->id];

    while ($queue) {
      foreach ($childIds->get(array_pop($queue), []) as $id) {
        if (! isset($ids[$id])) {
          $ids[$id] = $id;
          $queue[] = $id;
        }
      }
    }

    return array_values($ids);
  }

  public function inventoryCode(): string
  {
    return sprintf('%s/%02d', static::CODE_PREFIX, $this->id);
  }

  public function fullTitle(): string
  {
    return $this->ancestors()->push($this)->pluck('title')->join(' > ');
  }

  /**
   * id => full title, with one query for the whole tree.
   */
  public static function fullTitleList(): array
  {
    $types = static::query()->orderBy('id')->get()->keyBy('id');

    $types->each(function ($type) use ($types) {
      $type->setRelation('parent', $types->get($type->parent_id));
    });

    return $types->map->fullTitle()->all();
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