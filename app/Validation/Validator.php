<?php

namespace App\Validation;

use Illuminate\Validation\Validator as BaseValidator;

class Validator extends BaseValidator
{
  /**
   * Reject line breaks in email addresses. RFC validation accepts folded
   * whitespace, which allows mail header injection (GHSA-5vg9-5847-vvmq).
   *
   * @param  string  $attribute
   * @param  mixed  $value
   * @param  array  $parameters
   * @return bool
   */
  public function validateEmail($attribute, $value, $parameters)
  {
    return parent::validateEmail($attribute, $value, $parameters)
      && !preg_match('/[\r\n]/', (string) $value);
  }
}
