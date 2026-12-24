<?php

namespace App\Http\Requests\Inventory;

use App\Domains\Inventory\Models\InventoryLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and update rules for a location. Permissions are checked by the routes.
 */
class LocationRequest extends FormRequest
{
  public function authorize()
  {
    return true;
  }

  public function rules()
  {
    $location = ($id = $this->route('id')) ? InventoryLocation::findOrFail($id) : null;
    $parentRules = ['nullable', 'integer', Rule::exists('inventory_locations', 'id')];

    // On update, the parent cannot be the location itself or one of its descendants
    if ($location) {
      $parentRules[] = Rule::notIn($location->selfAndDescendantIds());
    }

    // An update without parent_id keeps the parent, so check the name against that one
    $parentId = $this->has('parent_id') ? $this->input('parent_id') : optional($location)->parent_id;

    return [
      'title' => [
        'required', 'string', 'max:255',
        Rule::unique('inventory_locations', 'title')->where('parent_id', $parentId)->ignore($location),
      ],
      'parent_id' => $parentRules,
    ];
  }
}
