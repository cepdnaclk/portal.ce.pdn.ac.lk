<?php

namespace Tests\Feature\Backend\Services;

use App\Domains\Auth\Models\User;
use App\Domains\Email\Models\ApiKey;
use App\Domains\Email\Models\PortalApp;
use App\Http\Livewire\Backend\PortalAppTable;
use Livewire\Livewire;
use Tests\TestCase;

class PortalAppScopeTest extends TestCase
{
  private function loginAsAppsManager(): void
  {
    $user = User::factory()->admin()->create();
    $user->assignRole('Apps Manager');
    $this->actingAs($user);
  }

  private function app_with(array $scopes): PortalApp
  {
    return PortalApp::create(['name' => 'System A', 'status' => PortalApp::STATUS_ACTIVE, 'scopes' => $scopes]);
  }

  private function postType(PortalApp $app)
  {
    return $this->postJson('/api/inventory/v1/components/types', ['title' => 'Scoped'], ['X-API-KEY' => ApiKey::issue($app)[1]]);
  }

  private function emailHistory(PortalApp $app)
  {
    return $this->getJson('/api/email/v1/history', ['X-API-KEY' => ApiKey::issue($app)[1]]);
  }

  public function test_a_key_only_reaches_the_services_in_its_apps_scopes()
  {
    $email = $this->app_with(['email']);
    $inventory = $this->app_with(['inventory']);
    $none = $this->app_with([]);

    $this->postType($email)->assertForbidden();
    $this->postType($none)->assertForbidden();
    $this->emailHistory($inventory)->assertForbidden();
    $this->emailHistory($none)->assertForbidden();
    $this->assertDatabaseMissing('component_types', ['title' => 'Scoped']);

    $this->postType($inventory)->assertStatus(201);
    $this->emailHistory($email)->assertOk();
  }

  public function test_an_app_is_created_with_the_chosen_scopes()
  {
    $this->loginAsAppsManager();

    $this->get(route('dashboard.services.apps'))->assertSee('name="scopes[]"', false);
    $this->post(route('dashboard.services.apps.store'), ['name' => 'New', 'scopes' => ['inventory']])
      ->assertSessionHasNoErrors();

    $this->assertSame(['inventory'], PortalApp::firstWhere('name', 'New')->scopes);
  }

  public function test_the_app_table_lists_scopes()
  {
    $this->loginAsAppsManager();
    $this->app_with(['inventory']);

    Livewire::test(PortalAppTable::class)
      ->assertSeeHtml('<span class="badge bg-info">Inventory</span>')
      ->assertDontSeeHtml('<span class="text-muted">None</span>');
  }

  public function test_scopes_can_be_changed_and_cleared()
  {
    $this->loginAsAppsManager();
    $app = $this->app_with(['email']);
    $url = route('dashboard.services.apps.scopes', $app);

    $this->get(route('dashboard.services.apps.keys', $app))->assertOk()->assertSee('name="scopes[]"', false);

    $this->put($url, ['scopes' => ['email', 'inventory']])->assertRedirect(route('dashboard.services.apps.keys', $app));
    $this->assertSame(['email', 'inventory'], $app->fresh()->scopes);

    $this->put($url, [])->assertSessionHasNoErrors();
    $this->assertSame([], $app->fresh()->scopes);
  }

  public function test_an_unknown_scope_is_rejected()
  {
    $this->loginAsAppsManager();
    $app = $this->app_with(['email']);

    $this->put(route('dashboard.services.apps.scopes', $app), ['scopes' => ['root']])
      ->assertSessionHasErrors('scopes.0');
    $this->post(route('dashboard.services.apps.store'), ['name' => 'Bad', 'scopes' => ['root']])
      ->assertSessionHasErrors('scopes.0');

    $this->assertSame(['email'], $app->fresh()->scopes);
  }

  public function test_a_user_without_permission_cannot_change_scopes()
  {
    $app = $this->app_with(['email']);
    $this->actingAs(User::factory()->user()->create());

    $this->put(route('dashboard.services.apps.scopes', $app), ['scopes' => ['inventory']])->assertRedirect();

    $this->assertSame(['email'], $app->fresh()->scopes);
  }
}