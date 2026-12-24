<?php

namespace App\Http\Controllers\Frontend;

use App\Domains\Inventory\InventoryKind;

/**
 * Public, read only inventory pages. One set of views serves every kind.
 */
class InventoryController
{
  const PAGE_SIZE = 36;

  public function kind(string $kind)
  {
    $meta = InventoryKind::get($kind);
    $categories = $meta['type']::whereNull('parent_id')->orderBy('title')->get();

    return $this->browse($kind, __($meta['label']), $categories);
  }

  public function all(string $kind)
  {
    $meta = InventoryKind::get($kind);
    $items = $meta['item']::with('type.parent.parent')->orderBy('id')->paginate(self::PAGE_SIZE);

    return $this->browse($kind, __('All ' . $meta['label']), collect(), $items);
  }

  public function category(string $kind, $id)
  {
    $type = InventoryKind::get($kind)['type']::findOrFail($id);
    $categories = $type->children()->with('parent.parent')->orderBy('title')->get();
    $items = $type->items()->with('type.parent.parent')->orderBy('id')->paginate(self::PAGE_SIZE);

    return $this->browse($kind, $type->title, $categories, $items);
  }

  public function item(string $kind, $id)
  {
    $item = InventoryKind::get($kind)['item']::findOrFail($id);
    $path = $item->type->ancestors()->push($item->type);

    return view('frontend.inventory.item', compact('kind', 'item', 'path'));
  }

  /**
   * $items is null on the page that lists only the top level categories.
   */
  private function browse(string $kind, string $title, $categories, $items = null)
  {
    return view('frontend.inventory.browse', compact('kind', 'title', 'categories', 'items'));
  }
}
