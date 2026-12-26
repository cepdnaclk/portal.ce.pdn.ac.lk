<?php

namespace App\Http\Controllers\Backend;

use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\InventoryItem;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ItemRequest;

class InventoryItemController extends Controller
{
  public function index(string $kind)
  {
    return $this->page('index', $kind);
  }

  public function create(string $kind)
  {
    $class = InventoryKind::get($kind)['item'];

    return $this->form($kind, new $class);
  }

  public function store(ItemRequest $request, string $kind)
  {
    $item = InventoryKind::get($kind)['item']::create($request->payload());
    $request->syncLocations($item);

    return $this->toIndex($kind)->with('Success', __('Item created successfully.'));
  }

  public function show(string $kind, $id)
  {
    return $this->page('show', $kind, ['item' => $this->find($kind, $id)]);
  }

  public function edit(string $kind, $id)
  {
    return $this->form($kind, $this->find($kind, $id));
  }

  public function update(ItemRequest $request, string $kind, $id)
  {
    $item = $this->find($kind, $id);
    $item->update($request->payload());
    $request->syncLocations($item);

    return $this->toIndex($kind)->with('Success', __('Item updated successfully.'));
  }

  public function delete(string $kind, $id)
  {
    return $this->page('delete', $kind, ['item' => $this->find($kind, $id)]);
  }

  public function destroy(string $kind, $id)
  {
    $this->find($kind, $id)->delete();

    return $this->toIndex($kind)->with('Success', __('Item deleted successfully.'));
  }

  private function find(string $kind, $id): InventoryItem
  {
    return InventoryKind::get($kind)['item']::findOrFail($id);
  }

  private function form(string $kind, InventoryItem $item)
  {
    return $this->page('form', $kind, [
      'item' => $item,
      'types' => InventoryKind::get($kind)['type']::fullTitleList(),
      'locations' => collect(InventoryLocation::fullTitleList())->sort(),
    ]);
  }

  private function page(string $view, string $kind, array $data = [])
  {
    return view("backend.inventory.items.{$view}", $data + ['kind' => $kind, 'meta' => InventoryKind::get($kind)]);
  }

  private function toIndex(string $kind)
  {
    return redirect()->route('dashboard.inventory.items.index', $kind);
  }
}
