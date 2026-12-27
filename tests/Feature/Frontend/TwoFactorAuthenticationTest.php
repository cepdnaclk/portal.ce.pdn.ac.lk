<?php

namespace Tests\Feature\Frontend;

use App\Domains\Auth\Models\User;
use App\Http\Livewire\Backend\UsersTable;
use App\Http\Livewire\Frontend\TwoFactorAuthentication;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Two-factor login must survive the package replacement (plan.md step 2).
 */
class TwoFactorAuthenticationTest extends TestCase
{
  private function userWithTwoFactor(): User
  {
    $user = User::factory()->user()->create(['email' => '2fa@example.com', 'password' => 'secret']);
    $user->createTwoFactorAuth();
    $user->enableTwoFactorAuth();

    return $user->fresh();
  }

  private function wrongCode(User $user): string
  {
    return $user->makeTwoFactorCode() === '000000' ? '111111' : '000000';
  }

  private function login(array $extra = [])
  {
    return $this->post('/login', $extra + ['email' => '2fa@example.com', 'password' => 'secret']);
  }

  /** @test */
  public function login_without_a_code_leaves_the_user_a_guest()
  {
    $this->userWithTwoFactor();

    // The code prompt, not an error page.
    $this->login()->assertStatus(403)->assertSee('2fa_code');

    $this->assertGuest();
  }

  /** @test */
  public function login_with_a_wrong_code_leaves_the_user_a_guest()
  {
    $user = $this->userWithTwoFactor();
    $this->login(['2fa_code' => $this->wrongCode($user)]);

    $this->assertGuest();
  }

  /** @test */
  public function a_user_can_login_with_a_valid_code()
  {
    $user = $this->userWithTwoFactor();

    $this->login(['2fa_code' => $user->makeTwoFactorCode()]);

    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function a_user_can_login_with_a_recovery_code()
  {
    $user = $this->userWithTwoFactor();

    $code = $user->getRecoveryCodes()->first()['code'];

    $this->login(['2fa_code' => $code]);
    $this->assertAuthenticatedAs($user);

    auth()->logout();
    $this->login(['2fa_code' => $code]);
    $this->assertGuest();
  }

  /** @test */
  public function a_user_can_enable_two_factor_authentication()
  {
    $user = User::factory()->user()->create();
    $this->actingAs($user);

    $this->get(route('frontend.auth.account.2fa.create'))->assertOk();

    Livewire::test(TwoFactorAuthentication::class)
      ->set('code', $user->fresh()->makeTwoFactorCode())
      ->call('validateCode')
      ->assertHasNoErrors();

    $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
  }

  /** @test */
  public function the_setup_key_is_not_inside_the_icon()
  {
    $this->actingAs(User::factory()->user()->create());

    // Font Awesome gives an icon a fixed width, so text inside it wraps one letter per line.
    $this->get(route('frontend.auth.account.2fa.create'))->assertSee('<i class="fa fa-key"></i>', false);
  }

  /** @test */
  public function a_wrong_code_neither_enables_nor_disables_two_factor_authentication()
  {
    $user = User::factory()->user()->create();
    $this->actingAs($user);
    $this->get(route('frontend.auth.account.2fa.create'))->assertOk();

    Livewire::test(TwoFactorAuthentication::class)
      ->set('code', $this->wrongCode($user->fresh()))
      ->call('validateCode')
      ->assertHasErrors('code');
    $this->assertFalse($user->fresh()->hasTwoFactorEnabled());

    $enabled = $this->userWithTwoFactor();
    $this->actingAs($enabled);

    $this->delete(route('frontend.auth.account.2fa.destroy'), ['code' => $this->wrongCode($enabled)])
      ->assertSessionHasErrors('code');
    $this->assertTrue($enabled->fresh()->hasTwoFactorEnabled());
  }

  /** @test */
  public function a_user_can_disable_two_factor_authentication()
  {
    $user = $this->userWithTwoFactor();
    $this->actingAs($user);

    $this->delete(route('frontend.auth.account.2fa.destroy'), ['code' => $user->makeTwoFactorCode()])
      ->assertSessionHasNoErrors()
      ->assertRedirect('/intranet/account#two-factor-authentication');

    $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
  }

  /** @test */
  public function the_recovery_codes_page_links_back_to_the_two_factor_tab()
  {
    $this->actingAs($this->userWithTwoFactor());

    $this->withSession(['auth.password_confirmed_at' => time()])
      ->get(route('frontend.auth.account.2fa.show'))
      ->assertSee('href="' . route('intranet.user.account') . '#two-factor-authentication"', false);
  }

  /** @test */
  public function a_login_started_before_the_upgrade_can_still_be_finished()
  {
    $user = $this->userWithTwoFactor();

    // laragear/two-factor 2 encrypted each credential on its own.
    $this->withSession(['_2fa_login' => [
      'credentials' => ['email' => Crypt::encryptString('2fa@example.com'), 'password' => Crypt::encryptString('secret')],
      'remember' => false,
    ]])->post('/login', ['2fa_code' => $user->makeTwoFactorCode()]);

    $this->assertAuthenticatedAs($user);
  }

  /** First login step: correct password, no code. */
  private function passwordStep(array $extra = [])
  {
    return $this->login($extra)->assertStatus(403);
  }

  /** @test */
  public function the_second_step_needs_only_the_code()
  {
    $user = $this->userWithTwoFactor();

    $this->passwordStep();
    $this->assertGuest();
    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()])->assertRedirect(route(homeRoute()));
    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function a_wrong_code_can_be_corrected_without_the_password()
  {
    $user = $this->userWithTwoFactor();

    $this->passwordStep();
    $this->post('/login', ['2fa_code' => $this->wrongCode($user)])
      ->assertStatus(422)
      ->assertSee(__('two-factor::validation.totp_code'));
    $this->assertGuest();
    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()]);
    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function a_code_alone_is_not_enough()
  {
    $user = $this->userWithTwoFactor();

    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()])->assertSessionHasErrors(['email', 'password']);
    $this->assertGuest();
  }

  /** @test */
  public function a_wrong_password_never_reaches_the_code_step()
  {
    $user = $this->userWithTwoFactor();

    $this->post('/login', ['email' => '2fa@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()])->assertSessionHasErrors('password');
    $this->assertGuest();
  }

  /** @test */
  public function the_second_step_cannot_switch_to_another_account()
  {
    $this->userWithTwoFactor();
    $other = User::factory()->user()->create(['email' => 'other@example.com', 'password' => 'secret']);

    $this->passwordStep();
    $this->post('/login', ['email' => $other->email, '2fa_code' => '123456'])->assertSessionHasErrors('password');
    $this->assertGuest();
  }

  /** @test */
  public function a_code_cannot_be_used_twice()
  {
    $user = $this->userWithTwoFactor();
    $code = $user->makeTwoFactorCode();

    $this->login(['2fa_code' => $code]);
    $this->assertAuthenticatedAs($user);
    auth()->logout();
    $this->login(['2fa_code' => $code]);
    $this->assertGuest();
  }

  /** @test */
  public function credentials_are_not_readable_in_the_code_form_or_the_session()
  {
    $user = User::factory()->user()->create(['email' => '2fa@example.com', 'password' => 'Unique-Pa55-phrase']);
    $user->createTwoFactorAuth();
    $user->enableTwoFactorAuth();

    $response = $this->post('/login', ['email' => '2fa@example.com', 'password' => 'Unique-Pa55-phrase', 'remember' => 'on']);

    $response->assertStatus(403)
      ->assertSee('name="2fa_code"', false)
      ->assertDontSee('Unique-Pa55-phrase')
      ->assertDontSee('2fa@example.com')
      ->assertDontSee('name="remember"', false);
    $this->assertStringNotContainsString('Unique-Pa55-phrase', serialize(session()->all()));
  }

  /** @test */
  public function remember_me_is_kept_until_the_code_is_accepted()
  {
    $user = $this->userWithTwoFactor();
    $cookie = auth()->guard()->getRecallerName();

    $this->passwordStep(['remember' => 'on'])->assertCookieMissing($cookie);
    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()])->assertCookie($cookie);
  }

  /** @test */
  public function an_abandoned_login_does_not_turn_on_remember_me()
  {
    $user = $this->userWithTwoFactor();

    $this->passwordStep(['remember' => 'on']);
    $this->login(['2fa_code' => $user->makeTwoFactorCode()])
      ->assertCookieMissing(auth()->guard()->getRecallerName());
    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function code_attempts_are_throttled_per_account()
  {
    $user = $this->userWithTwoFactor();
    User::factory()->user()->create(['email' => 'other@example.com', 'password' => 'secret']);

    $this->passwordStep();
    for ($i = 0; $i < 3; $i++) {
      $this->post('/login', ['2fa_code' => $this->wrongCode($user)])->assertStatus(422);
    }

    // Logging in to another account from the same address must not reset the count.
    $this->post('/login', ['email' => 'other@example.com', 'password' => 'secret']);
    $this->assertAuthenticated();
    auth()->logout();

    $this->login(['2fa_code' => $this->wrongCode($user)])->assertStatus(422);
    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()])->assertSessionHasErrors('email');
    $this->login(['2fa_code' => $user->makeTwoFactorCode()])->assertSessionHasErrors('email');
    $this->assertGuest();
  }

  /** @test */
  public function the_second_step_works_with_single_login()
  {
    config(['boilerplate.access.user.single_login' => true]);
    $user = $this->userWithTwoFactor();

    $this->passwordStep();
    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()])->assertRedirect(route(homeRoute()));
    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function inactive_users_cannot_login_with_a_valid_code()
  {
    $user = $this->userWithTwoFactor();
    $user->update(['active' => false]);

    $this->passwordStep();
    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()])->assertSessionHas('flash_danger');
    $this->assertGuest();
  }

  /** @test */
  public function admins_see_who_has_two_factor_authentication_enabled()
  {
    $enabled = $this->userWithTwoFactor();
    // Opened the enable page but never confirmed a code.
    $pending = User::factory()->user()->create();
    $pending->createTwoFactorAuth();
    $this->loginAsAdmin();

    foreach ([[$enabled, 'Yes'], [$pending, 'No']] as [$user, $label]) {
      $this->view('backend.auth.user.includes.2fa', ['user' => $user->fresh()])->assertSee($label);
      $this->get(route('dashboard.auth.user.show', $user))->assertOk();
    }

    Livewire::test(UsersTable::class)->assertSee($enabled->name)->assertSee($pending->name);
  }

  private function loginFrom(string $ip, array $extra)
  {
    return $this->withServerVariables(['REMOTE_ADDR' => $ip])->login($extra);
  }

  /** @test */
  public function wrong_codes_are_limited_per_account_from_any_address()
  {
    $user = $this->userWithTwoFactor();

    for ($i = 1; $i <= 10; $i++) {
      $this->loginFrom("10.0.0.$i", ['2fa_code' => $this->wrongCode($user)]);
    }

    $this->loginFrom('10.0.0.99', ['2fa_code' => $user->makeTwoFactorCode()]);
    $this->assertGuest();

    $this->travel(61)->minutes();
    $this->loginFrom('10.0.0.99', ['2fa_code' => $user->makeTwoFactorCode()]);
    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function a_wrong_password_does_not_use_up_the_code_limit()
  {
    $user = $this->userWithTwoFactor();

    for ($i = 1; $i <= 10; $i++) {
      $this->loginFrom("10.0.1.$i", ['password' => 'not-it', '2fa_code' => '000000']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.99'])
      ->post('/login', ['email' => '2fa@example.com', 'password' => 'secret', '2fa_code' => $user->makeTwoFactorCode()]);
    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function opening_another_page_keeps_the_pending_login()
  {
    $user = $this->userWithTwoFactor();
    $this->login();
    $this->get('/register');
    $this->get('/register');

    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()]);

    $this->assertAuthenticatedAs($user);
    $this->assertEmpty(session('_2fa_login'));
  }

  /** @test */
  public function returning_to_the_login_page_drops_the_pending_login()
  {
    $user = $this->userWithTwoFactor();
    $this->login();
    $this->get('/login')->assertOk()->assertSessionMissing('_2fa_login');

    $this->post('/login', ['2fa_code' => $user->makeTwoFactorCode()])->assertSessionHasErrors('email');

    $this->assertGuest();
  }
}
