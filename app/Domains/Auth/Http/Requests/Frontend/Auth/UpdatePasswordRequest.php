<?php

namespace App\Domains\Auth\Http\Requests\Frontend\Auth;

use Illuminate\Validation\Rules\Password;
use App\Domains\Auth\Rules\UnusedPassword;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdatePasswordRequest.
 */
class UpdatePasswordRequest extends FormRequest
{
  /**
   * Determine if the user is authorized to make this request.
   *
   * @return bool
   */
  public function authorize()
  {
    return true;
  }

  /**
   * Get the validation rules that apply to the request.
   *
   * @return array
   */
  public function rules()
  {
    return [
      'current_password' => ['required', 'max:100'],
      'password' => array_merge(
        [
          'required',
          'string',
          'confirmed',
          'max:100',
          Password::defaults(),
          new UnusedPassword($this->user()),
        ],
        config('boilerplate.access.user.password_history') ? ['different:current_password'] : []
      ),
    ];
  }
}