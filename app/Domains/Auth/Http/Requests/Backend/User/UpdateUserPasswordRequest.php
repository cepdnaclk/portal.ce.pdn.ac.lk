<?php

namespace App\Domains\Auth\Http\Requests\Backend\User;

use Illuminate\Validation\Rules\Password;
use App\Domains\Auth\Rules\UnusedPassword;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdateUserPasswordRequest.
 */
class UpdateUserPasswordRequest extends FormRequest
{
  /**
   * Determine if the user is authorized to make this request.
   *
   * @return bool
   */
  public function authorize()
  {
    return ! ($this->user->isMasterAdmin() && ! $this->user()->isMasterAdmin());
  }

  /**
   * Get the validation rules that apply to the request.
   *
   * @return array
   */
  public function rules()
  {
    return [
      'password' => [
        'required',
        'string',
        'confirmed',
        'max:100',
        Password::defaults(),
        new UnusedPassword((int) $this->segment(4)),
      ],
    ];
  }

  /**
   * Handle a failed authorization attempt.
   *
   * @return void
   *
   * @throws \Illuminate\Auth\Access\AuthorizationException
   */
  protected function failedAuthorization()
  {
    throw new AuthorizationException(__('Only the administrator can change their password.'));
  }
}