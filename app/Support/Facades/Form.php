<?php

namespace App\Support\Facades;

use App\Support\Html\FormBuilder;
use Illuminate\Support\Facades\Facade;

/**
 * @see FormBuilder
 */
class Form extends Facade
{
  protected static function getFacadeAccessor()
  {
    return FormBuilder::class;
  }
}
