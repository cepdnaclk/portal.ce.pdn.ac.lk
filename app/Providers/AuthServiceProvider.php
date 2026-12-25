<?php

namespace App\Providers;

use App\Domains\Auth\Services\PortalUserProvider;
use App\Domains\Email\Models\EmailDeliveryLog;
use App\Policies\EmailDeliveryLogPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Class AuthServiceProvider.
 */
class AuthServiceProvider extends ServiceProvider
{
  /**
   * The policy mappings for the application.
   *
   * @var array
   */
  protected $policies = [
    EmailDeliveryLog::class => EmailDeliveryLogPolicy::class,
  ];

  /**
   * Register any authentication / authorization services.
   *
   * @return void
   */
  public function boot()
  {
    $this->registerPolicies();

    Auth::provider('portal', fn($app, array $config) => new PortalUserProvider($app['hash'], $config['model']));

    // Implicitly grant "Admin" role all permissions
    // This works in the app by using gate-related functions like auth()->user->can() and @can()
    Gate::before(function ($user) {
      return $user->hasAllAccess() ? true : null;
    });

    // Learn when to use this instead: https://docs.spatie.be/laravel-permission/v3/basic-usage/super-admin/#gate-after
    //        Gate::after(function ($user) {
    //            return $user->hasAllAccess();
    //        });
  }
}