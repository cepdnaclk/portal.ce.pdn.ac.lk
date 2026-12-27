<?php

namespace Tests\Feature\Upgrade;

use App\Domains\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SanctumTest extends TestCase
{
  use RefreshDatabase;

  /** @test */
  public function a_token_can_be_created_with_an_expiry(): void
  {
    $expiresAt = now()->addDay()->startOfSecond();

    $token = User::factory()->create()->createToken('test', ['*'], $expiresAt);

    $this->assertEquals($expiresAt, $token->accessToken->fresh()->expires_at);
  }
}
