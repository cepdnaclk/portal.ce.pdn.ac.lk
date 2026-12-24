<?php

namespace App\Http\Controllers\API;

use App\Domains\Inventory\InventoryKind;
use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryTypeResource;
use Illuminate\Http\Request;

class InventoryTypeApiController extends Controller
{
  public function index(Request $request, string $kind)
  {
    $request->validate(['search' => 'nullable|string|max:255']);

    $types = InventoryKind::get($kind)['type']::with('parent.parent')
      ->when($request->query('search'), function ($query, $term) {
        $query->where(function ($query) use ($term) {
          foreach (['title', 'subtitle', 'description'] as $column) {
            $query->orWhere($column, 'like', "%{$term}%");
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
}
