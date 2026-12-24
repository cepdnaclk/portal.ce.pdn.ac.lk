<?php

namespace App\Http\Controllers\API;

use App\Domains\Inventory\InventoryKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\TypeRequest;
use App\Http\Resources\InventoryTypeResource;
use Illuminate\Http\Request;

class InventoryTypeApiController extends Controller
{
  public function index(Request $request, string $kind)
  {
    $request->validate(['search' => 'nullable|string|max:255']);

    $types = InventoryKind::get($kind)['type']::with('parent.parent')
      ->when($request->query('search') !== null, function ($query) use ($request) {
        // Escaped as in InventoryItem::scopeSearch, so % and _ match themselves
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $request->query('search')) . '%';

        $query->where(function ($query) use ($like) {
          foreach (['title', 'subtitle', 'description'] as $column) {
            $query->orWhereRaw("{$column} like ? escape '!'", [$like]);
          }
        });
      })
      ->orderBy('id')
      ->paginate(20)
      ->withQueryString();

    return InventoryTypeResource::collection($types);
  }

  public function show(string $kind, $id)
  {
    return new InventoryTypeResource(InventoryKind::get($kind)['type']::findOrFail($id));
  }

  public function store(TypeRequest $request, string $kind)
  {
    $type = InventoryKind::get($kind)['type']::create($request->payload());

    return (new InventoryTypeResource($type))->response()->setStatusCode(201);
  }

  public function update(TypeRequest $request, string $kind, $id)
  {
    $type = InventoryKind::get($kind)['type']::findOrFail($id);
    // PUT replaces: anything left out is cleared. The image stays unless one is uploaded.
    $type->update($request->payload() + ['parent_id' => null, 'subtitle' => null, 'description' => null]);

    return new InventoryTypeResource($type);
  }

  public function destroy(string $kind, $id)
  {
    $type = InventoryKind::get($kind)['type']::findOrFail($id);

    if ($type->isInUse()) {
      return response()->json(['message' => __('Can not delete the type while it has items or child types. Move or delete those first.')], 409);
    }

    $type->delete();

    return response()->noContent();
  }
}
