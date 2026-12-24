<?php

namespace App\Providers;

use App\Support\Html\FormBuilder;
use Illuminate\Validation\Rules\Password;
use App\Support\Facades\Socialite;
use App\Validation\Validator as AppValidator;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Opcodes\LogViewer\Facades\LogViewer;

/**
 * Class AppServiceProvider.
 */
class AppServiceProvider extends ServiceProvider
{
  /**
   * Register any application services.
   *
   * @return void
   */
  public function register()
  {
    // One instance per request so Form::model() and labels carry over to fields.
    $this->app->singleton(FormBuilder::class);

    //
  }

  /**
   * Bootstrap any application services.
   *
   * @return void
   */
  public function boot()
  {
    Paginator::useBootstrap();
    Schema::defaultStringLength(191);
    ini_set('max_execution_time', 120);
    AliasLoader::getInstance()->alias('Socialite', Socialite::class);

    // Laravel 8 gets no security releases, so harden the framework validator here
    Validator::resolver(function ($translator, $data, $rules, $messages, $customAttributes) {
      return new AppValidator($translator, $data, $rules, $messages, $customAttributes);
    });

    // At least 8 characters and not in a known breach.
    Password::defaults(fn() => Password::min(8)->uncompromised());

    // Checked in every environment, on top of the route middleware.
    LogViewer::auth(fn($request) => (bool) $request->user()?->hasAllAccess());

    // Email view namespace setup to support custom mail templates in resources/views/vendor/mail
    View::prependNamespace('mail', [resource_path('views/vendor/mail/html'), resource_path('views/vendor/mail/text')]);

    // Support enum column migration for Event::event_type
    if (Schema::getConnection()->getDriverName() !== 'sqlite') {
      Schema::getConnection()->getDoctrineConnection()
        ->getDatabasePlatform()
        ->registerDoctrineTypeMapping('enum', 'string');
    }
  }
}
