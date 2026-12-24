<?php

namespace App\Http\Controllers\API;

use App\Domains\Inventory\InventoryKind;
use App\Http\Controllers\Controller;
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

    $items = InventoryKind::get($kind)['item']::with('type.parent.parent')
      ->when($request->query('search'), function ($query, $term) {
        $query->search($term);
      })
      ->when($request->query('type'), function ($query, $typeId) {
        $query->where('type_id', $typeId);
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
}
