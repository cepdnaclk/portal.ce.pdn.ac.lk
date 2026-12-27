<?php

namespace Tests\Feature\Rules;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

/**
 * Policy: at least 8 characters and not in a known breach.
 */
class PasswordPolicyTest extends TestCase
{
  private function passes(string $password): bool
  {
    return Validator::make(['password' => $password], ['password' => Password::defaults()])->passes();
  }

  /** @test */
  public function a_password_needs_eight_characters_and_nothing_else()
  {
    $this->assertFalse($this->passes('abcdefg'));
    $this->assertTrue($this->passes('abcdefgh'));
  }

  /** @test */
  public function a_breached_password_is_refused()
  {
    $hash = strtoupper(sha1('breached-password'));

    $this->fakeBreachedPasswords(substr($hash, 5) . ':42');

    $this->assertFalse($this->passes('breached-password'));
  }
}
