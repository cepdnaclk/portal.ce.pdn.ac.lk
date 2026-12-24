<?php

namespace App\Http\Controllers\Backend;

use App\Domains\Inventory\Models\InventoryLocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\LocationRequest;

class InventoryLocationController extends Controller
{
  public function index()
  {
    return view('backend.inventory.locations.index');
  }

  public function create()
  {
    return view('backend.inventory.locations.form', [
      'location' => new InventoryLocation,
      'parents' => InventoryLocation::fullTitleList(),
    ]);
  }

  public function store(LocationRequest $request)
  {
    InventoryLocation::create($request->validated());

    return $this->toIndex()->with('Success', __('Location created successfully.'));
  }

  public function show($id)
  {
    $location = InventoryLocation::findOrFail($id);

    return view('backend.inventory.locations.show', [
      'location' => $location,
      'itemsByKind' => $location->itemsByKind(),
    ]);
  }

  public function edit($id)
  {
    $location = InventoryLocation::findOrFail($id);
    $parents = array_diff_key(InventoryLocation::fullTitleList(), array_flip($location->selfAndDescendantIds()));

    return view('backend.inventory.locations.form', compact('location', 'parents'));
  }

  public function update(LocationRequest $request, $id)
  {
    InventoryLocation::findOrFail($id)->update($request->validated());

    return $this->toIndex()->with('Success', __('Location updated successfully.'));
  }

  public function delete($id)
  {
    $location = InventoryLocation::findOrFail($id);

    return view('backend.inventory.locations.delete', [
      'location' => $location,
      'children' => $location->children,
      'itemsByKind' => $location->itemsByKind(),
    ]);
  }

  public function destroy($id)
  {
    $location = InventoryLocation::findOrFail($id);

    if ($location->isInUse()) {
      return $this->toIndex()
        ->withErrors(__('Can not delete the location while it has items or sub-locations. Move or delete those first.'));
    }

    $location->delete();

    return $this->toIndex()->with('Success', __('Location deleted successfully.'));
  }

  private function toIndex()
  {
    return redirect()->route('dashboard.inventory.locations.index');
  }
}
