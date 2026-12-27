<?php

namespace Tests\Feature\Frontend;

use App\Domains\Auth\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Class PasswordExpirationTest.
 */
class PasswordExpirationTest extends TestCase
{
  /** @test */
  public function a_user_can_access_the_password_expired()
  {
    config(['boilerplate.access.user.password_expires_days' => 30]);

    $user = User::factory()->user()->create();

    $this->actingAs($user);

    $this->get('/password/expired')->assertOk();
  }

  /** @test */
  public function a_user_with_an_expired_password_cannot_access_dashboard()
  {
    $user = User::factory()->passwordExpired()->create();

    $this->actingAs($user);

    $response = $this->get('/intranet/')->assertRedirect('/password/expired');

    $response->assertSessionHas('flash_warning', __('Your password has expired. We require you to change your password every :days days for security purposes.', [
      'days' => config('boilerplate.access.user.password_expires_days'),
    ]));
  }

  /** @test */
  public function a_user_with_an_expired_password_cannot_access_account()
  {
    $user = User::factory()->passwordExpired()->create();

    $this->actingAs($user);

    $response = $this->get('/intranet/account')->assertRedirect('/password/expired');

    $response->assertSessionHas('flash_warning', __('Your password has expired. We require you to change your password every :days days for security purposes.', [
      'days' => config('boilerplate.access.user.password_expires_days'),
    ]));
  }

  /** @test */
  public function password_expiration_update_requires_validation()
  {
    $this->actingAs(User::factory()->user()->create());

    $response = $this->patch('/password/expired');

    $response->assertSessionHasErrors(['current_password', 'password']);
  }

  /** @test */
  public function a_user_can_update_their_expired_password()
  {
    $user = User::factory()->passwordExpired()->create();

    $this->actingAs($user);

    $this->get('/intranet/account')->assertRedirect('/password/expired');

    $response = $this->patch('/password/expired', [
      'current_password' => 'secret',
      'password' => 'OC4Nzu270N!QBVi%U%qX',
      'password_confirmation' => 'OC4Nzu270N!QBVi%U%qX',
    ])->assertRedirect('/intranet/account');

    $response->assertSessionHas('flash_success', __('Password successfully updated.'));

    $this->get('/intranet/account')->assertOk();
  }

  /** @test */
  public function an_expired_password_is_not_changed_without_the_current_password()
  {
    $user = User::factory()->passwordExpired()->create();

    $this->actingAs($user);

    $this->patch('/password/expired', [
      'current_password' => 'not-the-password',
      'password' => 'OC4Nzu270N!QBVi%U%qX',
      'password_confirmation' => 'OC4Nzu270N!QBVi%U%qX',
    ])->assertSessionHas('flash_danger', __('That is not your old password.'))
      ->assertSessionMissing(['_old_input.current_password', '_old_input.password', '_old_input.password_confirmation']);

    $this->assertTrue(Hash::check('secret', $user->fresh()->password));
    $this->get('/intranet/account')->assertRedirect('/password/expired');
  }

  /** @test */
  public function a_password_just_older_than_the_limit_expires_and_a_newer_one_does_not()
  {
    config(['boilerplate.access.user.password_expires_days' => 30]);

    $this->actingAs(User::factory()->user()->create(['password_changed_at' => now()->subDays(29)]));
    $this->get('/intranet/account')->assertOk();

    $this->actingAs(User::factory()->user()->create(['password_changed_at' => now()->subDays(31)]));
    $this->get('/intranet/account')->assertRedirect('/password/expired');
  }
}
