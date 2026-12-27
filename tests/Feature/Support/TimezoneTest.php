<?php

namespace Tests\Feature\Support;

use App\Domains\Auth\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
  private function date(): Carbon
  {
    return Carbon::parse('2026-01-02 03:04:00', 'UTC');
  }

  /** @test */
  public function dates_are_shown_in_the_users_timezone_without_changing_the_original()
  {
    $this->actingAs(User::factory()->user()->create(['timezone' => 'Asia/Colombo']));
    $date = $this->date();

    $this->assertSame('Friday, January 2nd 2026, 8:34 AM +0530', timezone()->convertToLocal($date));
    $this->assertSame('08:34', timezone()->convertToLocal($date, 'H:i'));
    $this->assertSame('UTC', $date->timezoneName);
  }

  /** @test */
  public function the_app_timezone_is_used_for_guests_and_empty_dates_are_labelled()
  {
    config(['app.timezone' => 'UTC']);

    $this->assertSame('03:04', timezone()->convertToLocal($this->date(), 'H:i'));
    $this->assertSame(__('Empty'), timezone()->convertToLocal(null));
  }

  /** @test */
  public function the_display_date_directive_accepts_a_format()
  {
    config(['app.timezone' => 'UTC']);

    $date = $this->date();
    ob_start();
    eval('?>' . Blade::compileString("@displayDate(\$date, 'd/m, H:i')"));

    $this->assertSame('02/01, 03:04', ob_get_clean());
  }

  /** @test */
  public function logging_in_keeps_the_stored_timezone()
  {
    $user = User::factory()->user()->create([
      'email' => 'tz@example.com',
      'password' => 'secret',
      'timezone' => 'Asia/Colombo',
    ]);

    $this->post('/login', ['email' => 'tz@example.com', 'password' => 'secret']);

    $this->assertAuthenticatedAs($user);
    $this->assertSame('Asia/Colombo', $user->fresh()->timezone);
  }
}
