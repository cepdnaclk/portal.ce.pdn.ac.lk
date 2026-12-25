<?php

namespace App\Http\Controllers\Backend;

use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\InventoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\TypeRequest;

class InventoryTypeController extends Controller
{
  public function index(string $kind)
  {
    return $this->page('index', $kind);
  }

  public function create(string $kind)
  {
    $class = InventoryKind::get($kind)['type'];

    return $this->page('form', $kind, ['type' => new $class, 'parents' => $class::fullTitleList()]);
  }

  public function store(TypeRequest $request, string $kind)
  {
    InventoryKind::get($kind)['type']::create($request->payload());

    return $this->toIndex($kind)->with('Success', __('Type created successfully.'));
  }

  public function show(string $kind, $id)
  {
    return $this->page('show', $kind, ['type' => $this->find($kind, $id)]);
  }

  public function edit(string $kind, $id)
  {
    $type = $this->find($kind, $id);
    $parents = array_diff_key($type::fullTitleList(), array_flip($type->selfAndDescendantIds()));

    return $this->page('form', $kind, compact('type', 'parents'));
  }

  public function update(TypeRequest $request, string $kind, $id)
  {
    $this->find($kind, $id)->update($request->payload());

    return $this->toIndex($kind)->with('Success', __('Type updated successfully.'));
  }

  public function delete(string $kind, $id)
  {
    $type = $this->find($kind, $id);

    return $this->page('delete', $kind, [
      'type' => $type,
      'children' => $type->children,
      'items' => $type->items,
    ]);
  }

  public function destroy(string $kind, $id)
  {
    $type = $this->find($kind, $id);

    if ($type->isInUse()) {
      return $this->toIndex($kind)
        ->withErrors(__('Can not delete the type while it has items or child types. Move or delete those first.'));
    }

    $type->delete();

    return $this->toIndex($kind)->with('Success', __('Type deleted successfully.'));
  }

  private function find(string $kind, $id): InventoryType
  {
    return InventoryKind::get($kind)['type']::findOrFail($id);
  }

  private function page(string $view, string $kind, array $data = [])
  {
    return view("backend.inventory.types.{$view}", $data + ['kind' => $kind, 'meta' => InventoryKind::get($kind)]);
  }

  private function toIndex(string $kind)
  {
    return redirect()->route('dashboard.inventory.types.index', $kind);
  }
}
