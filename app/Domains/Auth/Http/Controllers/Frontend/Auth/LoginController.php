<?php

namespace App\Domains\Auth\Http\Controllers\Frontend\Auth;

use App\Domains\Auth\Events\User\UserLoggedIn;
use App\Rules\Captcha;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Session\EncryptedStore;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laragear\TwoFactor\TwoFactorLoginHelper;

/**
 * Class LoginController.
 */
class LoginController
{
  /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

  use AuthenticatesUsers {
    throttleKey as typedThrottleKey;
  }

  /** Wrong two-factor codes allowed per account and hour, from any address. */
  private const MAX_CODE_ATTEMPTS = 10;

  /**
   * Where to redirect users after login.
   *
   * @return string
   */
  public function redirectPath()
  {
    return route(homeRoute());
  }

  /**
   * Show the application's login form.
   *
   * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
   */
  public function showLoginForm()
  {
    // Back at the start, so drop the credentials of a login still waiting for its code.
    session()->forget(config('two-factor.login.key'));

    return view('frontend.auth.login');
  }

  /**
   * Validate the user login request.
   *
   * @param  \Illuminate\Http\Request  $request
   * @return void
   *
   * @throws \Illuminate\Validation\ValidationException
   */
  protected function validateLogin(Request $request)
  {
    if ($this->resumePendingLogin($request)) {
      return;
    }

    $request->validate([
      $this->username() => ['required', 'max:255', 'string'],
      'password' => ['required', 'string', 'max:100'],
      'g-recaptcha-response' => ['required_if:captcha_status,true', new Captcha],
    ], [
      'g-recaptcha-response.required_if' => __('validation.required', ['attribute' => 'captcha']),
    ]);
  }

  /**
   * After a correct password the two-factor package keeps the encrypted credentials
   * in the session for the next request, which carries only the code.
   *
   * Put them back on the request, so attempts are throttled under the same account
   * as the password step and single_login still has the password.
   */
  private function resumePendingLogin(Request $request): bool
  {
    $session = $request->session();
    $key = config('two-factor.login.key');
    $credentials = $session->get("$key.credentials");

    if (! $credentials || $request->hasAny([$this->username(), 'password'])) {
      // A new login must not inherit "remember me" from an abandoned one.
      $session->forget($key);

      return false;
    }

    // The package leaves encryption to the session when the session is encrypted.
    if (! $session instanceof EncryptedStore) {
      // A login started before the upgrade holds each value encrypted on its own.
      $credentials = is_string($credentials)
        ? Crypt::decrypt($credentials)
        : array_map([Crypt::class, 'decryptString'], $credentials);
    }

    $request->merge($credentials);

    return true;
  }

  /**
   * Attempt to log the user into the application.
   *
   * Do not use the guard's own attempt() here: it does not check the two-factor code.
   *
   * @param  \Illuminate\Http\Request  $request
   * @return bool
   */
  protected function attemptLogin(Request $request)
  {
    $codeKey = $this->limitCodeAttempts($request);

    try {
      // Not the Auth2FA facade, which keeps the first request it was resolved with.
      $loggedIn = app(TwoFactorLoginHelper::class)->attempt(
        $this->credentials($request),
        $request->filled('remember')
      );

      if ($loggedIn && $codeKey) {
        RateLimiter::clear($codeKey);
      }

      return $loggedIn;
    } catch (HttpResponseException $exception) {
      // The password was correct, but the code is missing (403) or wrong (422).
      $this->incrementLoginAttempts($request);
      $exception->getResponse()->setStatusCode($request->filled('2fa_code') ? 422 : 403);

      throw $exception;
    }
  }

  /**
   * Throttle per matched account, not per typed email. The database collation can
   * match many spellings of an email (invisible characters, accents) to one account.
   */
  protected function throttleKey(Request $request)
  {
    $user = $this->guard()->getProvider()->retrieveByCredentials($this->credentials($request));

    return $user
      ? 'login|' . $user->getAuthIdentifier() . '|' . $request->ip()
      : $this->typedThrottleKey($request);
  }

  /**
   * The login throttle counts per address and account, so it does not stop code
   * guessing from many addresses. This one counts per account, before the code is
   * checked, and only for a correct password so that others cannot lock a user out.
   *
   * @return string|null The limiter key, to clear after a successful login.
   *
   * @throws \Illuminate\Validation\ValidationException
   */
  private function limitCodeAttempts(Request $request): ?string
  {
    if (! $request->filled('2fa_code')) {
      return null;
    }

    $provider = $this->guard()->getProvider();
    $credentials = $this->credentials($request);
    $user = $provider->retrieveByCredentials($credentials);

    if (! $user || ! $provider->validateCredentials($user, $credentials)) {
      return null;
    }

    $key = '2fa-code|' . $user->getAuthIdentifier();

    if (RateLimiter::hit($key, 3600) > self::MAX_CODE_ATTEMPTS) {
      $seconds = RateLimiter::availableIn($key);

      throw ValidationException::withMessages([
        $this->username() => [__('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)])],
      ]);
    }

    return $key;
  }

  /**
   * The user has been authenticated.
   *
   * @param  Request  $request
   * @param $user
   * @return mixed
   */
  protected function authenticated(Request $request, $user)
  {
    if (! $user->isActive()) {
      auth()->logout();

      return redirect()->route('frontend.auth.login')->withFlashDanger(__('Your account has been deactivated.'));
    }

    event(new UserLoggedIn($user));

    if (config('boilerplate.access.user.single_login')) {
      auth()->logoutOtherDevices($request->password);
    }
  }
}