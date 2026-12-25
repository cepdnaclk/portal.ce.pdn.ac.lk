<?php

namespace Tests;

use App\Domains\Auth\Http\Middleware\TwoFactorAuthenticationStatus;
use App\Domains\Auth\Models\Role;
use App\Domains\Auth\Models\User;
use App\Domains\Tenant\Models\Tenant;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;

/**
 * Class TestCase.
 */
abstract class TestCase extends BaseTestCase
{
  use CreatesApplication, RefreshDatabase;

  /**
   * Seed once with the fresh migration, not per test: the seeders TRUNCATE,
   * which on MySQL commits the test transaction and leaks data between tests.
   */
  protected $seed = true;

  public function setUp(): void
  {
    parent::setUp();

    // Never call the live breached-password service. swap() binds the factory
    // into the container; Http::fake() alone does not reach the verifier.
    $this->fakeBreachedPasswords('');

    $this->withoutMiddleware(RequirePassword::class);
    $this->withoutMiddleware(TwoFactorAuthenticationStatus::class);
  }

  /**
   * phpunit.xml lets DB_* environment variables win (for the MySQL CI job), so
   * refuse anything but a throwaway database before RefreshDatabase wipes it.
   */
  protected function setUpTraits()
  {
    $database = config('database.connections.' . config('database.default') . '.database');

    if ($database !== ':memory:' && substr($database, -5) !== '_test') {
      throw new \RuntimeException("Tests would wipe \"{$database}\". Use :memory: or a database ending in _test.");
    }

    return parent::setUpTraits();
  }

  protected function fakeBreachedPasswords(string $body): void
  {
    $http = new HttpFactory();
    $http->fake(['api.pwnedpasswords.com/*' => $http->response($body)]);
    Http::swap($http);
  }

  protected function getAdminRole()
  {
    return Role::find(1);
  }

  protected function getMasterAdmin()
  {
    return User::find(1);
  }

  protected function loginAsAdmin($admin = false)
  {
    if (! $admin) {
      $admin = $this->getMasterAdmin();
    }

    $this->actingAs($admin);

    return $admin;
  }


  protected function loginAsEditor()
  {
    $newsEditorRole = Role::where('name', 'Editor')->first();
    $user = User::factory()->admin()->create(['name' => 'Test Editor']);
    $user->assignRole($newsEditorRole->name);
    $this->assignDefaultTenant($user);
    $this->actingAs($user);

    return $user;
  }

  protected function loginAsCourseManager()
  {
    $courseManagerRole = Role::where('name', 'Course Manager')->first();
    $user = User::factory()->user()->create(['name' => 'Test Course Manager']);
    $user->assignRole($courseManagerRole->name);
    $this->assignDefaultTenant($user);
    $this->actingAs($user);

    return $user;
  }

  protected function loginAsInventoryManager()
  {
    $inventoryManagerRole = Role::where('name', 'Inventory Manager')->first();
    $user = User::factory()->user()->create(['name' => 'Test Inventory Manager']);
    $user->assignRole($inventoryManagerRole->name);
    $this->assignDefaultTenant($user);
    $this->actingAs($user);

    return $user;
  }

  protected function assignDefaultTenant(User $user): void
  {
    $defaultTenantId = Tenant::defaultId();

    if ($defaultTenantId) {
      $user->tenants()->sync([$defaultTenantId]);
    }
  }


  protected function logout()
  {
    return auth()->logout();
  }
}
