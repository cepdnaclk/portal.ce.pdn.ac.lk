<?php

use App\Domains\Inventory\InventoryKind;
use App\Http\Controllers\Backend\InventoryTypeController;
use Illuminate\Support\Facades\Route;
use Tabuna\Breadcrumbs\Trail;

// Inventory. One set of routes serves every kind.
Route::group([
  'middleware' => ['permission:user.access.inventory.editor|user.access.inventory.viewer'],
  'where' => ['kind' => implode('|', array_keys(InventoryKind::KINDS)), 'id' => '[0-9]+'],
], function () {

  Route::get('inventory', function () {
    return view('backend.inventory.index');
  })->name('inventory.index')
    ->breadcrumbs(function (Trail $trail) {
      $trail->push(__('Home'), route('dashboard.home'))
        ->push(__('Inventory'), route('dashboard.inventory.index'));
    });

  // Home > Inventory > {Kind} Types [> page]
  $trailFor = function (Trail $trail, string $kind, ?string $page = null) {
    $trail->push(__('Home'), route('dashboard.home'))
      ->push(__('Inventory'), route('dashboard.inventory.index'))
      ->push(__(InventoryKind::get($kind)['singular'] . ' Types'), route('dashboard.inventory.types.index', $kind));

    if ($page) {
      $trail->push(__($page));
    }
  };

  Route::group(['prefix' => 'inventory/{kind}/types'], function () use ($trailFor) {

    Route::get('/', [InventoryTypeController::class, 'index'])
      ->name('inventory.types.index')
      ->breadcrumbs(function (Trail $trail, $kind) use ($trailFor) {
        $trailFor($trail, $kind);
      });

    Route::get('/{id}', [InventoryTypeController::class, 'show'])
      ->name('inventory.types.show')
      ->breadcrumbs(function (Trail $trail, $kind, $id) use ($trailFor) {
        $trailFor($trail, $kind, 'View');
      });

    // Only Editors have access to these functionalities
    Route::group(['middleware' => ['permission:user.access.inventory.editor']], function () use ($trailFor) {

      Route::get('/create', [InventoryTypeController::class, 'create'])
        ->name('inventory.types.create')
        ->breadcrumbs(function (Trail $trail, $kind) use ($trailFor) {
          $trailFor($trail, $kind, 'Create');
        });

      Route::post('/', [InventoryTypeController::class, 'store'])
        ->name('inventory.types.store');

      Route::get('/edit/{id}', [InventoryTypeController::class, 'edit'])
        ->name('inventory.types.edit')
        ->breadcrumbs(function (Trail $trail, $kind, $id) use ($trailFor) {
          $trailFor($trail, $kind, 'Edit');
        });

      Route::put('/{id}', [InventoryTypeController::class, 'update'])
        ->name('inventory.types.update');

      Route::get('/delete/{id}', [InventoryTypeController::class, 'delete'])
        ->name('inventory.types.delete')
        ->breadcrumbs(function (Trail $trail, $kind, $id) use ($trailFor) {
          $trailFor($trail, $kind, 'Delete');
        });

      Route::delete('/{id}', [InventoryTypeController::class, 'destroy'])
        ->name('inventory.types.destroy');
    });
  });
});
