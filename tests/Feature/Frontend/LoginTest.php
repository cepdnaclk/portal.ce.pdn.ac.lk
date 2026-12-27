<?php

namespace Tests\Feature\Frontend;

use App\Domains\Auth\Events\User\UserLoggedIn;
use App\Domains\Auth\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Class LoginTest.
 */
class LoginTest extends TestCase
{
  /** @test */
  public function the_login_route_exists()
  {
    $this->get('/login')->assertStatus(200);
  }

  /** @test */
  public function login_requires_validation()
  {
    $response = $this->post('/login');

    $response->assertSessionHasErrors(['email', 'password']);
  }

  /** @test */
  public function signing_in_moves_the_password_to_the_configured_cost_without_counting_as_a_change()
  {
    // single_login rewrites the hash too, so keep it out of this.
    config(['boilerplate.access.user.single_login' => false]);

    // A hash at another cost than the configured one, as after a BCRYPT_ROUNDS change.
    $hash = password_hash('secret', PASSWORD_BCRYPT, ['cost' => 5]);
    $changedAt = now()->subMonth()->startOfSecond();
    $user = User::factory()->user()->create(['email' => 'old@example.com', 'password' => $hash, 'password_changed_at' => $changedAt]);

    $this->post('/login', ['email' => 'old@example.com', 'password' => 'secret']);

    $this->assertAuthenticatedAs($user);
    $this->assertFalse(Hash::needsRehash($user->fresh()->password));
    $this->assertEquals($changedAt, $user->fresh()->password_changed_at);
  }

  /** @test */
  public function signing_in_does_not_add_to_the_password_history()
  {
    config(['boilerplate.access.user.password_history' => 3]);

    // Laravel rewrites the hash when the cost differs, and single_login does so on every login.
    foreach ([false, true] as $singleLogin) {
      config(['boilerplate.access.user.single_login' => $singleLogin]);
      $hash = password_hash('secret', PASSWORD_BCRYPT, ['cost' => 5]);
      $user = User::factory()->user()->create(['password' => $hash]);

      $this->post('/login', ['email' => $user->email, 'password' => 'secret']);

      $this->assertAuthenticatedAs($user);
      $this->assertNotSame($hash, $user->fresh()->password);
      $this->assertSame([$hash], $user->passwordHistories()->pluck('password')->all());
      auth()->logout();
    }
  }

  /** @test */
  public function a_user_can_login_with_email_and_password()
  {
    Event::fake();

    $user = User::factory()->create([
      'email' => 'john@example.com',
      'password' => 'secret',
    ]);

    $this->post('/login', [
      'email' => 'john@example.com',
      'password' => 'secret',
    ])->assertRedirect(route(homeRoute()));

    Event::assertDispatched(function (UserLoggedIn $event) use ($user) {
      return $event->user->id === $user->id;
    });

    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function inactive_users_cant_login()
  {
    User::factory()->inactive()->create([
      'email' => 'john@example.com',
      'password' => 'secret',
    ]);

    $response = $this->post('/login', [
      'email' => 'john@example.com',
      'password' => 'secret',
    ]);

    $response->assertSessionHas('flash_danger', __('Your account has been deactivated.'));
    $this->assertFalse($this->isAuthenticated());
  }

  /** @test */
  public function cant_login_with_invalid_credentials()
  {
    $this->withoutExceptionHandling();
    $this->expectException(ValidationException::class);

    $response = $this->post('/login', [
      'email' => 'not-existend@user.com',
      'password' => '9s8gy8s9diguh4iev',
    ]);

    $response->assertSessionHas('flash_danger', __('These credentials do not match our records.'));
    $this->assertFalse($this->isAuthenticated());
  }

  /** @test */
  public function a_users_ip_and_login_time_is_updated_on_login()
  {
    $user = User::factory()->create([
      'email' => 'john@example.com',
      'password' => 'secret',
      'last_login_at' => null,
      'last_login_ip' => null,
    ]);

    $this->post('/login', [
      'email' => 'john@example.com',
      'password' => 'secret',
    ]);

    $this->assertDatabaseMissing('users', [
      'id' => $user->id,
      'last_login_at' => null,
      'last_login_ip' => null,
    ]);
  }

  /** @test */
  public function a_user_can_log_out()
  {
    $user = User::factory()->user()->create();

    $this->actingAs($user)
      ->post('/logout')
      ->assertRedirect('/');

    $this->assertFalse($this->isAuthenticated());
  }
}