<?php

namespace Tests\Feature\Rules;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class EmailValidationTest extends TestCase
{
  /** @test */
  public function it_rejects_line_breaks_in_email_addresses(): void
  {
    $rules = ['email' => ['email']];

    $this->assertTrue(Validator::make(['email' => 'user@eng.pdn.ac.lk'], $rules)->passes());
    $this->assertFalse(Validator::make(['email' => "\"foo\r\n bar\"@eng.pdn.ac.lk"], $rules)->passes());
    $this->assertFalse(Validator::make(['email' => "user@eng.pdn.ac.lk\r\nBcc: a@example.com"], $rules)->passes());
  }

  /** @test */
  public function it_applies_to_every_address_in_an_array(): void
  {
    $data = ['to' => ['user@eng.pdn.ac.lk', "\"foo\r\n bar\"@eng.pdn.ac.lk"]];

    $this->assertFalse(Validator::make($data, ['to.*' => ['email']])->passes());
  }
}
