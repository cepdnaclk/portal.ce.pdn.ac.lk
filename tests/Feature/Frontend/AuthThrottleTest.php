<?php

namespace Tests\Feature\Frontend;

use App\Domains\Auth\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthThrottleTest extends TestCase
{
  /** MySQL collations ignore some characters, such as U+034F. SQLite does not, so imitate it. */
  private function matchEmailsLikeMySql(): void
  {
    Auth::provider('loose', fn ($app, $config) => new class($app['hash'], $config['model']) extends EloquentUserProvider
    {
      public function retrieveByCredentials(array $credentials)
      {
        if (isset($credentials['email'])) {
          $credentials['email'] = str_replace("\u{034F}", '', $credentials['email']);
        }

        return parent::retrieveByCredentials($credentials);
      }
    });

    config(['auth.providers.users.driver' => 'loose']);
    Auth::forgetGuards();
  }

  /** @test */
  public function other_spellings_of_an_email_share_the_login_throttle()
  {
    $this->matchEmailsLikeMySql();
    User::factory()->user()->create(['email' => 'john@example.com', 'password' => 'secret']);

    for ($i = 1; $i <= 5; $i++) {
      $this->post('/login', ['email' => substr_replace('john@example.com', "\u{034F}", $i, 0), 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => "john\u{034F}\u{034F}@example.com", 'password' => 'secret'])
      ->assertSessionHasErrors('email');
    $this->assertGuest();
  }

  /** @test */
  public function disabling_two_factor_authentication_is_throttled()
  {
    $user = User::factory()->user()->create();
    $user->createTwoFactorAuth();
    $user->enableTwoFactorAuth();
    $this->actingAs($user->fresh());

    $wrong = $user->makeTwoFactorCode() === '000000' ? '111111' : '000000';

    for ($i = 1; $i <= 10; $i++) {
      $this->delete(route('frontend.auth.account.2fa.destroy'), ['code' => $wrong]);
    }

    $this->delete(route('frontend.auth.account.2fa.destroy'), ['code' => $user->makeTwoFactorCode()])
      ->assertStatus(429);
    $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
  }
}
