<?php

namespace App\Domains\Inventory\Models\Traits;

use Illuminate\Support\Collection;

/**
 * A tree stored with a parent_id column.
 */
trait HasTree
{
  public function parent()
  {
    return $this->belongsTo(static::class, 'parent_id');
  }

  public function children()
  {
    return $this->hasMany(static::class, 'parent_id');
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

  public function fullTitle(): string
  {
    return $this->ancestors()->push($this)->pluck('title')->join(' > ');
  }

  /**
   * id => full title, with one query for the whole tree.
   */
  public static function fullTitleList(): array
  {
    $nodes = static::query()->orderBy('id')->get()->keyBy('id');

    $nodes->each(function ($node) use ($nodes) {
      $node->setRelation('parent', $nodes->get($node->parent_id));
    });

    return $nodes->map->fullTitle()->all();
  }
}
