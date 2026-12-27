<?php

namespace Tests\Feature\Frontend;

use App\Domains\Auth\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Converts the rows written by laraguard to the format laragear/two-factor reads.
 */
class TwoFactorMigrationTest extends TestCase
{
  // RFC 6238 test vector: this secret gives 081804 at this time.
  private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
  private const TIME = 1111111109;
  private const CODE = '081804';

  protected function tearDown(): void
  {
    // MySQL commits on schema changes, so the next test needs a fresh database.
    RefreshDatabaseState::$migrated = false;

    parent::tearDown();
  }

  private function migration()
  {
    // Run as "artisan migrate" does, with no open transaction. MySQL ends the test's
    // transaction on a schema change, but Laravel would still count it.
    if (DB::getDriverName() !== 'sqlite') {
      DB::reconnect();
    }

    return require database_path('migrations/2026_12_24_000002_encrypt_two_factor_authentications.php');
  }

  private function row(User $user): object
  {
    return DB::table('two_factor_authentications')->where('authenticatable_id', $user->id)->first();
  }

  /** A user whose row looks the way laraguard 3 wrote it, in the old schema. */
  private function legacyUser(array $attributes = []): User
  {
    $this->migration()->down();

    $user = User::factory()->user()->create(['email' => 'legacy@example.com', 'password' => 'secret']);
    DB::table('two_factor_authentications')->insert($attributes + [
      'authenticatable_type' => $user->getMorphClass(),
      'authenticatable_id' => $user->id,
      'shared_secret' => self::SECRET,
      'enabled_at' => '2005-01-01 00:00:00',
      'label' => 'Portal:legacy@example.com',
      'digits' => 6,
      'seconds' => 30,
      'window' => 1,
      'algorithm' => 'sha1',
      'recovery_codes' => json_encode([
        ['code' => 'USEDCODE', 'used_at' => '2005-02-01T00:00:00.000000Z'],
        ['code' => 'FREECODE', 'used_at' => null],
      ]),
      'created_at' => '2005-01-01 00:00:00',
      'updated_at' => '2005-01-01 00:00:00',
    ]);

    return $user;
  }

  private function login(string $code)
  {
    return $this->post('/login', ['email' => 'legacy@example.com', 'password' => 'secret', '2fa_code' => $code]);
  }

  /** @test */
  public function a_code_from_the_old_secret_still_logs_the_user_in()
  {
    $user = $this->legacyUser();
    $this->migration()->up();

    $this->assertStringNotContainsString(self::SECRET, $this->row($user)->shared_secret);
    $this->assertStringNotContainsString('FREECODE', $this->row($user)->recovery_codes);
    $this->assertSame('2005-01-01 00:00:00', $this->row($user)->updated_at);

    $this->travelTo(Carbon::createFromTimestamp(self::TIME));
    $this->login('000000');
    $this->assertGuest();
    $this->login(self::CODE);
    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function old_recovery_codes_keep_their_used_state()
  {
    $user = $this->legacyUser();
    $this->migration()->up();

    $this->login('USEDCODE');
    $this->assertGuest();
    $this->login('FREECODE');
    $this->assertAuthenticatedAs($user);
  }

  /** @test */
  public function up_can_run_twice()
  {
    $user = $this->legacyUser();
    $this->migration()->up();
    $converted = $this->row($user);
    $this->migration()->up();

    $this->assertEquals($converted, $this->row($user));
  }

  /** @test */
  public function up_does_not_encrypt_again_under_a_different_key()
  {
    $user = $this->legacyUser();
    $this->migration()->up();
    $converted = $this->row($user);

    Crypt::swap(new Encrypter(random_bytes(32), 'AES-256-CBC'));
    $this->migration()->up();
    $this->assertEquals($converted, $this->row($user));

    // Going back with the wrong key must fail loudly and leave the row alone.
    try {
      $this->migration()->down();
      $this->fail('down() accepted a different key.');
    } catch (DecryptException) {
      $this->assertEquals($converted, $this->row($user));
    }
  }

  /** @test */
  public function down_restores_the_old_format_and_can_run_twice()
  {
    $user = $this->legacyUser();
    $before = $this->row($user);
    $this->migration()->up();
    $this->migration()->down();
    $this->migration()->down();

    $after = $this->row($user);
    $this->assertSame(json_decode($before->recovery_codes, true), json_decode($after->recovery_codes, true));
    unset($before->recovery_codes, $after->recovery_codes);
    $this->assertEquals($before, $after);

    $this->migration()->up();
    $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
  }

  /** @test */
  public function a_failed_down_changes_no_row()
  {
    $first = $this->legacyUser();
    $second = User::factory()->user()->create();
    $copy = (array) $this->row($first);
    unset($copy['id']);
    DB::table('two_factor_authentications')->insert(['authenticatable_id' => $second->id] + $copy);
    $this->migration()->up();
    $converted = $this->row($first);

    // The second row was encrypted under a key we no longer have.
    DB::table('two_factor_authentications')->where('authenticatable_id', $second->id)->update([
      'shared_secret' => (new Encrypter(random_bytes(32), 'AES-256-CBC'))->encryptString(self::SECRET),
    ]);

    try {
      $this->migration()->down();
      $this->fail('down() accepted a row from another key.');
    } catch (DecryptException) {
      $this->assertEquals($converted, $this->row($first));
    }
  }

  /** @test */
  public function a_row_without_recovery_codes_is_converted()
  {
    $user = $this->legacyUser(['recovery_codes' => null, 'enabled_at' => null]);
    $this->migration()->up();

    $this->assertNull($this->row($user)->recovery_codes);
    $this->assertSame(self::SECRET, $user->fresh()->twoFactorAuth->shared_secret);
    $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
  }
}
