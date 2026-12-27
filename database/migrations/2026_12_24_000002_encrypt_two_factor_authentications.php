<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laraguard stored secrets and recovery codes as plain text. Its replacement,
 * laragear/two-factor, stores both encrypted with APP_KEY.
 *
 * Both directions skip values that are already converted, so either can be run
 * again after a failure part way through.
 */
return new class extends Migration
{
  public function up(): void
  {
    // Encrypted values do not fit in a string column and are not valid JSON.
    $this->changeColumns(function (Blueprint $table) {
      $table->text('shared_secret')->change();
      $table->text('recovery_codes')->nullable()->change();
    });

    $this->convert(fn (string $value, bool $isPlain) => $isPlain ? Crypt::encryptString($value) : $value);
  }

  public function down(): void
  {
    // A wrong APP_KEY throws here, before any column is changed back.
    $this->convert(fn (string $value, bool $isPlain) => $isPlain ? $value : Crypt::decryptString($value));

    $this->changeColumns(function (Blueprint $table) {
      $table->string('shared_secret')->change();
      $table->json('recovery_codes')->nullable()->change();
    });
  }

  private function changeColumns(callable $changes): void
  {
    // SQLite does not enforce lengths and stores JSON as text, so nothing has to
    // change. Its table rebuild also fails on this table's index name.
    if (DB::getDriverName() !== 'sqlite') {
      Schema::table('two_factor_authentications', $changes);
    }
  }

  /** All rows or none: a half-converted table would lock some users out. */
  private function convert(callable $convert): void
  {
    DB::transaction(fn () => DB::table('two_factor_authentications')->orderBy('id')->each(function ($row) use ($convert) {
      // Look at the plain format, not at whether decryption works: with a changed
      // APP_KEY that check would encrypt an already encrypted value again.
      $secretIsPlain = preg_match('/^[A-Z2-7]+=*$/', $row->shared_secret) === 1;
      $codes = $row->recovery_codes;

      DB::table('two_factor_authentications')->where('id', $row->id)->update([
        'shared_secret' => $convert($row->shared_secret, $secretIsPlain),
        'recovery_codes' => $codes === null ? null : $convert($codes, json_decode($codes) !== null),
      ]);
    }));
  }
};
