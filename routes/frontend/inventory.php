<?php

use App\Domains\Inventory\InventoryKind;
use App\Http\Controllers\Frontend\InventoryController;
use Illuminate\Support\Facades\Route;
use Tabuna\Breadcrumbs\Trail;

// Public inventory. No login needed. The entry links are on the intranet home page.
Route::group([
  'prefix' => 'inventory',
  'where' => ['kind' => implode('|', array_keys(InventoryKind::KINDS)), 'id' => '[0-9]+'],
], function () {

  // Home [> Intranet] > {Kind} [> category > sub category]
  $trailFor = function (Trail $trail, string $kind, $types = []) {
    $trail->parent(auth()->check() ? 'intranet.user.index' : 'frontend.index')
      ->push(__(InventoryKind::get($kind)['label']), route('frontend.inventory.kind', $kind));

    foreach ($types as $type) {
      $trail->push($type->title, route('frontend.inventory.category', [$kind, $type->id]));
    }
  };

  Route::get('search', [InventoryController::class, 'search'])
    ->name('inventory.search')
    ->breadcrumbs(function (Trail $trail) {
      $trail->parent(auth()->check() ? 'intranet.user.index' : 'frontend.index')
        ->push(__('Search'), route('frontend.inventory.search'));
    });

  Route::get('{kind}', [InventoryController::class, 'kind'])
    ->name('inventory.kind')
    ->breadcrumbs(function (Trail $trail, $kind) use ($trailFor) {
      $trailFor($trail, $kind);
    });

  Route::get('{kind}/all', [InventoryController::class, 'all'])
    ->name('inventory.all')
    ->breadcrumbs(function (Trail $trail, $kind) use ($trailFor) {
      $trailFor($trail, $kind);
      $trail->push(__('All'));
    });

  Route::get('{kind}/category/{id}', [InventoryController::class, 'category'])
    ->name('inventory.category')
    ->breadcrumbs(function (Trail $trail, $kind, $id) use ($trailFor) {
      $type = InventoryKind::get($kind)['type']::findOrFail($id);
      $trailFor($trail, $kind, $type->ancestors()->push($type));
    });

  Route::get('{kind}/item/{id}', [InventoryController::class, 'item'])
    ->name('inventory.item')
    ->breadcrumbs(function (Trail $trail, $kind, $id) use ($trailFor) {
      $item = InventoryKind::get($kind)['item']::findOrFail($id);
      $trailFor($trail, $kind, $item->type->ancestors()->push($item->type));
      $trail->push($item->title);
    });
});