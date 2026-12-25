<?php

namespace App\Domains\Auth\Http\Controllers\Frontend\Auth;

use Illuminate\Validation\Rules\Password;
use App\Domains\Auth\Rules\UnusedPassword;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Class ResetPasswordController.
 */
class ResetPasswordController
{
  /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

  use ResetsPasswords {
    sendResetResponse as sendSignedInResetResponse;
  }

  /**
   * Where to redirect users after resetting their password.
   *
   * @var string
   */
  protected $redirectTo = RouteServiceProvider::HOME;

  /**
   * @return string
   */
  public function redirectPath()
  {
    return route(homeRoute());
  }

  /**
   * A reset link proves access to the email address only, so do not sign in users
   * with two-factor authentication. They sign in with their code.
   *
   * @param  \App\Domains\Auth\Models\User  $user
   * @param  string  $password
   * @return void
   */
  protected function resetPassword($user, $password)
  {
    $this->setUserPassword($user, $password);
    $user->setRememberToken(Str::random(60));
    $user->save();

    event(new PasswordReset($user));

    if (! $user->hasTwoFactorEnabled()) {
      $this->guard()->login($user);
    }
  }

  /**
   * @param  \Illuminate\Http\Request  $request
   * @param  string  $response
   * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
   */
  protected function sendResetResponse(Request $request, $response)
  {
    if ($this->guard()->guest() && ! $request->wantsJson()) {
      return redirect()->route('frontend.auth.login')->withFlashSuccess(trans($response));
    }

    return $this->sendSignedInResetResponse($request, $response);
  }

  /**
   * Get the password reset validation rules.
   *
   * @return array
   */
  protected function rules()
  {
    return [
      'token' => ['required'],
      'email' => ['required', 'max:255', 'email'],
      'password' => [
        'required',
        'string',
        'confirmed',
        'max:100',
        Password::defaults(),
        new UnusedPassword(request('email')),
      ],
    ];
  }

  /**
   * Display the password reset view for the given token.
   *
   * If no token is present, display the link request form.
   *
   * @param  \Illuminate\Http\Request  $request
   * @param  string|null  $token
   * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
   */
  public function showResetForm(Request $request, $token = null)
  {
    return view('frontend.auth.passwords.reset')
      ->withToken($token)
      ->withEmail($request->email);
  }
}