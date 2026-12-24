<?php

namespace App\Http\Requests\Inventory;

use App\Domains\Inventory\InventoryKind;
use Illuminate\Validation\Rule;

/**
 * Create and update rules for an item of any kind. Extends TypeRequest for payload().
 */
class ItemRequest extends TypeRequest
{
  protected $model = 'item';

  public function rules()
  {
    $kind = InventoryKind::get($this->route('kind'));

    $rules = [
      'title' => 'required|string|max:255',
      // IDs overlap between kinds, so check this kind's own type table
      'type_id' => ['required', 'integer', Rule::exists((new $kind['type'])->getTable(), 'id')],
      'thumb' => self::THUMB_RULES,
    ];

    foreach ($kind['item']::fields() as $name => $field) {
      $rules[$name] = $field['rules'];
    }

    return $rules;
  }
}
