<?php

use App\Domains\Inventory\InventoryKind;
use App\Http\Controllers\Backend\InventoryItemController;
use App\Http\Controllers\Backend\InventoryLocationController;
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

  // Locations are shared by every kind, so they have no {kind}
  $trailFor = function (Trail $trail, ?string $page = null) {
    $trail->push(__('Home'), route('dashboard.home'))
      ->push(__('Inventory'), route('dashboard.inventory.index'))
      ->push(__('Locations'), route('dashboard.inventory.locations.index'));

    if ($page) {
      $trail->push(__($page));
    }
  };

  Route::group(['prefix' => 'inventory/locations'], function () use ($trailFor) {
    $controller = InventoryLocationController::class;

    Route::get('/', [$controller, 'index'])
      ->name('inventory.locations.index')
      ->breadcrumbs(function (Trail $trail) use ($trailFor) {
        $trailFor($trail);
      });

    Route::get('/{id}', [$controller, 'show'])
      ->name('inventory.locations.show')
      ->breadcrumbs(function (Trail $trail, $id) use ($trailFor) {
        $trailFor($trail, 'View');
      });

    // Only Editors have access to these functionalities
    Route::group(['middleware' => ['permission:user.access.inventory.editor']], function () use ($controller, $trailFor) {

      Route::get('/create', [$controller, 'create'])
        ->name('inventory.locations.create')
        ->breadcrumbs(function (Trail $trail) use ($trailFor) {
          $trailFor($trail, 'Create');
        });

      Route::post('/', [$controller, 'store'])
        ->name('inventory.locations.store');

      Route::get('/edit/{id}', [$controller, 'edit'])
        ->name('inventory.locations.edit')
        ->breadcrumbs(function (Trail $trail, $id) use ($trailFor) {
          $trailFor($trail, 'Edit');
        });

      Route::put('/{id}', [$controller, 'update'])
        ->name('inventory.locations.update');

      Route::get('/delete/{id}', [$controller, 'delete'])
        ->name('inventory.locations.delete')
        ->breadcrumbs(function (Trail $trail, $id) use ($trailFor) {
          $trailFor($trail, 'Delete');
        });

      Route::delete('/{id}', [$controller, 'destroy'])
        ->name('inventory.locations.destroy');
    });
  });

  $sections = [
    'types' => ['Types', InventoryTypeController::class],
    'items' => ['Items', InventoryItemController::class],
  ];

  foreach ($sections as $section => [$suffix, $controller]) {
    // Home > Inventory > {Kind} Types|Items [> page]
    $trailFor = function (Trail $trail, string $kind, ?string $page = null) use ($section, $suffix) {
      $trail->push(__('Home'), route('dashboard.home'))
        ->push(__('Inventory'), route('dashboard.inventory.index'))
        ->push(__(InventoryKind::get($kind)['singular'] . ' ' . $suffix), route("dashboard.inventory.{$section}.index", $kind));

      if ($page) {
        $trail->push(__($page));
      }
    };

    Route::group(['prefix' => "inventory/{kind}/{$section}"], function () use ($section, $controller, $trailFor) {

      Route::get('/', [$controller, 'index'])
        ->name("inventory.{$section}.index")
        ->breadcrumbs(function (Trail $trail, $kind) use ($trailFor) {
          $trailFor($trail, $kind);
        });

      Route::get('/{id}', [$controller, 'show'])
        ->name("inventory.{$section}.show")
        ->breadcrumbs(function (Trail $trail, $kind, $id) use ($trailFor) {
          $trailFor($trail, $kind, 'View');
        });

      // Only Editors have access to these functionalities
      Route::group(['middleware' => ['permission:user.access.inventory.editor']], function () use ($section, $controller, $trailFor) {

        Route::get('/create', [$controller, 'create'])
          ->name("inventory.{$section}.create")
          ->breadcrumbs(function (Trail $trail, $kind) use ($trailFor) {
            $trailFor($trail, $kind, 'Create');
          });

        Route::post('/', [$controller, 'store'])
          ->name("inventory.{$section}.store");

        Route::get('/edit/{id}', [$controller, 'edit'])
          ->name("inventory.{$section}.edit")
          ->breadcrumbs(function (Trail $trail, $kind, $id) use ($trailFor) {
            $trailFor($trail, $kind, 'Edit');
          });

        Route::put('/{id}', [$controller, 'update'])
          ->name("inventory.{$section}.update");

        Route::get('/delete/{id}', [$controller, 'delete'])
          ->name("inventory.{$section}.delete")
          ->breadcrumbs(function (Trail $trail, $kind, $id) use ($trailFor) {
            $trailFor($trail, $kind, 'Delete');
          });

        Route::delete('/{id}', [$controller, 'destroy'])
          ->name("inventory.{$section}.destroy");
      });
    });
  }
});
