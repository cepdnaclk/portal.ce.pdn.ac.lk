<?php

namespace Tests\Feature\Frontend;

use App\Domains\Auth\Models\User;
use App\Http\Livewire\Frontend\TwoFactorAuthentication;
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
    return $this->post('/login', ['email' => '2fa@example.com', 'password' => 'secret'] + $extra);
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
      ->assertSessionHasNoErrors();

    $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
  }
}
