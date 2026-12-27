<?php

namespace App\Domains\Auth\Http\Requests\Backend\User;

use Illuminate\Validation\Rules\Password;
use App\Domains\Auth\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Class StoreUserRequest.
 */
class StoreUserRequest extends FormRequest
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
      'type' => ['required', Rule::in([User::TYPE_ADMIN, User::TYPE_USER])],
      'name' => ['required', 'max:100'],
      'email' => ['required', 'max:255', 'email', Rule::unique('users')],
      'password' => ['required', 'string', 'confirmed', 'max:100', Password::defaults()],
      'active' => ['sometimes', 'in:1'],
      'email_verified' => ['sometimes', 'in:1'],
      'send_confirmation_email' => ['sometimes', 'in:1'],
      'roles' => ['sometimes', 'array'],
      'roles.*' => [Rule::exists('roles', 'id')->where('type', $this->type)],
      'permissions' => ['sometimes', 'array'],
      'permissions.*' => [Rule::exists('permissions', 'id')->where('type', $this->type)],
      'tenants' => ['sometimes', 'array'],
      'tenants.*' => [Rule::exists('tenants', 'id')],
    ];
  }

  /**
   * @return array
   */
  public function messages()
  {
    return [
      'roles.*.exists' => __('One or more roles were not found or are not allowed to be associated with this user type.'),
      'permissions.*.exists' => __('One or more permissions were not found or are not allowed to be associated with this user type.'),
      'tenants.*.exists' => __('One or more tenants were not found or are not allowed to be associated with this user.'),
    ];
  }
}
