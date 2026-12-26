<?php

namespace App\Http\Controllers\API;

use App\Domains\Inventory\InventoryKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ItemRequest;
use App\Http\Resources\InventoryItemResource;
use Illuminate\Http\Request;

class InventoryItemApiController extends Controller
{
  public function index(Request $request, string $kind)
  {
    $request->validate([
      'search' => 'nullable|string|max:255',
      'type' => 'nullable|integer',
    ]);

    $items = InventoryKind::get($kind)['item']::with('type.parent.parent', 'locations.parent.parent')
      ->when($request->query('search') !== null, function ($query) use ($request) {
        $query->search($request->query('search'));
      })
      ->when($request->query('type') !== null, function ($query) use ($request) {
        $query->where('type_id', $request->query('type'));
      })
      ->orderBy('id')
      ->paginate(20)
      ->withQueryString();

    return InventoryItemResource::collection($items);
  }

  public function show(string $kind, $id)
  {
    return new InventoryItemResource(InventoryKind::get($kind)['item']::findOrFail($id));
  }

  public function store(ItemRequest $request, string $kind)
  {
    $item = InventoryKind::get($kind)['item']::create($request->payload());
    $request->syncLocations($item);
    // Reload, so that database defaults appear in the response
    $item->refresh();

    return (new InventoryItemResource($item))->response()->setStatusCode(201);
  }

  public function update(ItemRequest $request, string $kind, $id)
  {
    $item = InventoryKind::get($kind)['item']::findOrFail($id);

    // PUT replaces: a field left out is cleared. The image stays unless one is uploaded.
    $cleared = array_map(function ($field) {
      return $field['input'] === 'checkbox' ? false : null;
    }, $item::fields());

    $item->update($request->payload() + $cleared);
    // Not cleared when left out, like the image, so older clients cannot erase them
    $request->syncLocations($item);

    return new InventoryItemResource($item);
  }

  public function destroy(string $kind, $id)
  {
    InventoryKind::get($kind)['item']::findOrFail($id)->delete();

    return response()->noContent();
  }
}
