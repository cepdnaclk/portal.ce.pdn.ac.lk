<?php

namespace App\Domains\Auth\Services;

use App\Domains\Auth\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Class PortalUserProvider.
 */
class PortalUserProvider extends EloquentUserProvider
{
  /**
   * A login can rewrite the hash of an unchanged password. Save it without model
   * events, so UserObserver does not log it as a new password in the history.
   */
  public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false)
  {
    User::withoutEvents(fn() => parent::rehashPasswordIfRequired($user, $credentials, $force));
  }
}
