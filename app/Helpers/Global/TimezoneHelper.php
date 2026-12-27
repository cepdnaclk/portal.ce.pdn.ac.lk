<?php

use App\Support\Timezone;

if (! function_exists('timezone')) {
  /**
   * Access the timezone helper.
   */
  function timezone(): Timezone
  {
    return resolve(Timezone::class);
  }
}
