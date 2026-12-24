<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Shows stored dates in the signed-in user's timezone.
 */
class Timezone
{
  public function convertToLocal(?CarbonInterface $date, ?string $format = null): string
  {
    if (is_null($date)) {
      return __('Empty');
    }

    return $date->copy()
      ->setTimezone(auth()->user()->timezone ?? config('app.timezone'))
      ->format($format ?? config('timezone.format'));
  }
}
