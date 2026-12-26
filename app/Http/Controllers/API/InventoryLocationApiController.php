<?php

namespace App\Http\Controllers\API;

use App\Domains\Inventory\Models\InventoryLocation;
use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryLocationResource;

class InventoryLocationApiController extends Controller
{
  public function index()
  {
    return InventoryLocationResource::collection(
      InventoryLocation::with('parent.parent')->orderBy('id')->paginate(20)->withQueryString()
    );
  }

  public function show($id)
  {
    $location = InventoryLocation::findOrFail($id);
    $resource = new InventoryLocationResource($location);
    $resource->itemsByKind = $location->itemsByKind();

    return $resource;
  }
}
