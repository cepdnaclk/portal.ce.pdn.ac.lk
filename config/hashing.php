<?php

return [

  /*
    |--------------------------------------------------------------------------
    | Default Hash Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default hash driver that will be used to hash
    | passwords for your application. By default, the bcrypt algorithm is
    | used; however, you remain free to modify this option if you wish.
    |
    | Supported: "bcrypt", "argon", "argon2id"
    |
    */

  'driver' => 'bcrypt',

  /*
    |--------------------------------------------------------------------------
    | Bcrypt Options
    |--------------------------------------------------------------------------
    |
    | Here you may specify the configuration options that should be used when
    | passwords are hashed using the Bcrypt algorithm. This will allow you
    | to control the amount of time it takes to hash the given password.
    |
    */

  'bcrypt' => [
    'rounds' => env('BCRYPT_ROUNDS', 10),
  ],

  /*
    |--------------------------------------------------------------------------
    | Argon Options
    |--------------------------------------------------------------------------
    |
    | Here you may specify the configuration options that should be used when
    | passwords are hashed using the Argon algorithm. These will allow you
    | to control the amount of time it takes to hash the given password.
    |
    */

  'argon' => [
    'memory' => 1024,
    'threads' => 2,
    'time' => 2,
  ],

  /*
    |--------------------------------------------------------------------------
    | Rehash On Login
    |--------------------------------------------------------------------------
    |
    | Signing in moves a password to the configured bcrypt cost if it differs.
    | lab404/laravel-impersonate builds its own session guard that ignores this
    | setting and always does so, which makes false here have no effect.
    |
    */

  'rehash_on_login' => true,

];
