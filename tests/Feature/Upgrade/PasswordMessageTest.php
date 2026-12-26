<?php

namespace Tests\Feature\Upgrade;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

class PasswordMessageTest extends TestCase
{
  /** @test */
  public function a_breached_password_has_a_readable_message(): void
  {
    $hash = strtoupper(sha1('password123'));
    $this->fakeBreachedPasswords(substr($hash, 5) . ':10');

    $validator = Validator::make(['password' => 'password123'], ['password' => Password::defaults()]);

    $this->assertStringContainsString('data leak', $validator->errors()->first('password'));
  }
}
