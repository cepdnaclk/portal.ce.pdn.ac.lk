<?php

use App\Domains\Inventory\InventoryKind;
use App\Domains\Tenant\Models\Tenant;
use App\Http\Controllers\API\ArticleApiController;
use App\Http\Controllers\API\NewsApiController;
use App\Http\Controllers\API\EventApiController;
use App\Http\Controllers\API\V2\EventApiController as EventApiV2Controller;
use App\Http\Controllers\API\CourseApiController;
use App\Http\Controllers\API\EmailApiController;
use App\Http\Controllers\API\InventoryItemApiController;
use App\Http\Controllers\API\InventoryLocationApiController;
use App\Http\Controllers\API\InventoryTypeApiController;
use App\Http\Controllers\API\SemesterApiController;
use App\Http\Controllers\API\TaxonomyApiController;
use App\Http\Controllers\API\V2\AnnouncementApiController as AnnouncementApiV2Controller;
use App\Http\Controllers\API\V2\ArticleApiController as ArticleApiV2Controller;
use App\Http\Controllers\API\V2\NewsApiController as NewsApiV2Controller;
use App\Http\Controllers\API\V2\TaxonomyApiController as TaxonomyApiV2Controller;

// --------------------------------------------------------------
// V1 API Routes
// --------------------------------------------------------------

// News (Public)
Route::group(['prefix' => 'news/v1', 'as' => 'api.news.'], function () {
  Route::get('/', [NewsApiController::class, 'index']);
  Route::get('/{id}', [NewsApiController::class, 'show']);
});

// Articles (Public)
Route::group(['prefix' => 'articles/v1', 'as' => 'api.articles.'], function () {
  Route::get('/', [ArticleApiController::class, 'index']);
  Route::get('/{id}', [ArticleApiController::class, 'show']);
  Route::get('/category/{category}', [ArticleApiController::class, 'category']);
});

// Events (Public)
Route::group(['prefix' => 'events/v1', 'as' => 'api.events.'], function () {
  Route::get('', [EventApiController::class, 'index']);
  Route::get('/upcoming', [EventApiController::class, 'upcoming']);
  Route::get('/past', [EventApiController::class, 'past']);
  Route::get('/{id}', [EventApiController::class, 'show']);
});

// Academics (Public)
Route::group(['prefix' => 'academic/v1/undergraduate', 'as' => 'api.academic.undergraduate.'], function () {
  Route::get('/courses', [CourseApiController::class, 'index']);
  Route::get('/semesters', [SemesterApiController::class, 'index']);
});

// Taxonomy (Public)
Route::group(['prefix' => 'taxonomy/v1/', 'as' => 'api.taxonomy.'], function () {
  Route::get('/', [TaxonomyApiController::class, 'index'])->name('index');
  Route::get('/{taxonomy_code}', [TaxonomyApiController::class, 'get_taxonomy'])->name('get');
  Route::get(
    'term/{term_code}',
    [TaxonomyApiController::class, 'get_term']
  )->name('term.get');
});


// Inventory locations (Public, read only)
Route::group([
  'prefix' => 'inventory/v1/locations',
  'as' => 'api.inventory.locations.',
  'where' => ['id' => '[0-9]+'],
], function () {
  Route::get('/', [InventoryLocationApiController::class, 'index'])->name('index');
  Route::get('/{id}', [InventoryLocationApiController::class, 'show'])->name('show');
});

// Inventory (Public to read, App Management API key with the inventory scope to write)
Route::group([
  'prefix' => 'inventory/v1/{kind}',
  'as' => 'api.inventory.',
  'where' => ['kind' => implode('|', array_keys(InventoryKind::KINDS)), 'id' => '[0-9]+'],
], function () {
  Route::get('/types', [InventoryTypeApiController::class, 'index'])->name('types.index');
  Route::get('/types/{id}', [InventoryTypeApiController::class, 'show'])->name('types.show');
  Route::get('/items', [InventoryItemApiController::class, 'index'])->name('items.index');
  Route::get('/items/{id}', [InventoryItemApiController::class, 'show'])->name('items.show');

  Route::group(['middleware' => ['api.key:inventory']], function () {
    Route::post('/types', [InventoryTypeApiController::class, 'store'])->name('types.store');
    Route::put('/types/{id}', [InventoryTypeApiController::class, 'update'])->name('types.update');
    Route::delete('/types/{id}', [InventoryTypeApiController::class, 'destroy'])->name('types.destroy');
    Route::post('/items', [InventoryItemApiController::class, 'store'])->name('items.store');
    Route::put('/items/{id}', [InventoryItemApiController::class, 'update'])->name('items.update');
    Route::delete('/items/{id}', [InventoryItemApiController::class, 'destroy'])->name('items.destroy');
  });
});

// Email Service (Protected by API Key and Rate Limiting)
Route::group(['prefix' => 'email/v1', 'as' => 'api.email.', 'middleware' => ['api.key:email', 'throttle:email-service']], function () {
  Route::post('/send', [EmailApiController::class, 'send'])->name('send');
  Route::get('/history', [EmailApiController::class, 'history'])->name('history');
});


// --------------------------------------------------------------
// V2 API Routes
// --------------------------------------------------------------

Route::group(['as' => 'api.v2.'], function () {
  // Tenants Endpoints ------------------------------------
  Route::get('/tenants/v2', function () {
    $tenants = Tenant::all(['name', 'slug', 'url', 'description']);
    return response()->json($tenants);
  })->name('tenants.index');

  // News Endpoints ---------------------------------------
  Route::get('/news/v2', function () {
    // Redirect to default tenant news endpoint
    $defaultTenant = Tenant::default()->slug ?? 'default';
    return redirect()->to("/api/news/v2/{$defaultTenant}");
  })->name('news.default');

  Route::group(['prefix' => 'news/v2/{tenant_slug}', 'as' => 'news.'], function () {
    Route::get('/', [NewsApiV2Controller::class, 'index'])->name('index');
    Route::get('/{id}', [NewsApiV2Controller::class, 'show'])->name('show');
  });

  // Articles Endpoints ---------------------------------------
  Route::get('/articles/v2', function () {
    // Redirect to default tenant articles endpoint
    $defaultTenant = Tenant::default()->slug ?? 'default';
    return redirect()->to("/api/articles/v2/{$defaultTenant}");
  })->name('articles.default');

  Route::group(['prefix' => 'articles/v2/{tenant_slug}', 'as' => 'articles.'], function () {
    Route::get('/', [ArticleApiV2Controller::class, 'index'])->name('index');
    Route::get('/{id}', [ArticleApiV2Controller::class, 'show'])->name('show');
    Route::get('/category/{category}', [ArticleApiV2Controller::class, 'category'])->name('category');
  });

  // Events Endpoints -------------------------------------
  Route::get('/events/v2', function () {
    // Redirect to default tenant events endpoint
    $defaultTenant = Tenant::default()->slug ?? 'default';
    return redirect()->to("/api/events/v2/{$defaultTenant}");
  })->name('events.default');

  Route::group(['prefix' => 'events/v2/{tenant_slug}', 'as' => 'events.'], function () {
    Route::get('', [EventApiV2Controller::class, 'index'])->name('index');
    Route::get('/upcoming', [EventApiV2Controller::class, 'upcoming'])->name('upcoming');
    Route::get('/past', [EventApiV2Controller::class, 'past'])->name('past');
    Route::get('/{id}', [EventApiV2Controller::class, 'show'])->name('show');
  });

  // Announcements Endpoints ------------------------------
  Route::get('/announcements/v2', function () {
    // Redirect to default tenant news endpoint
    $defaultTenant = Tenant::default()->slug ?? 'default';
    return redirect()->to("/api/announcements/v2/{$defaultTenant}");
  })->name('announcements.default');

  Route::group(['prefix' => 'announcements/v2/{tenant_slug}', 'as' => 'announcements.'], function () {
    Route::get('', [AnnouncementApiV2Controller::class, 'index'])->name('index');
  });

  // Taxonomy Endpoints ----------------------------------
  Route::get('/taxonomy/v2', function () {
    // Redirect to default tenant taxonomy endpoint
    $defaultTenant = Tenant::default()->slug ?? 'default';
    return redirect()->to("/api/taxonomy/v2/{$defaultTenant}");
  });

  Route::group(['prefix' => 'taxonomy/v2/{tenant_slug}', 'as' => 'taxonomy.'], function () {
    Route::get('/', [TaxonomyApiV2Controller::class, 'index'])->name('index');
    Route::get('/{taxonomy_code}', [TaxonomyApiV2Controller::class, 'get_taxonomy'])->name('get_taxonomy');
    Route::get('/term/{term_code}', [TaxonomyApiV2Controller::class, 'get_term'])->name('get_term');
  });
});