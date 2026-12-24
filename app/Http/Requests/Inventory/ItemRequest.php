<?php

namespace App\Http\Requests\Inventory;

use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\InventoryItem;
use Illuminate\Support\Arr;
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
      'title' => 'required|string|max:191',
      // IDs overlap between kinds, so check this kind's own type table
      'type_id' => ['required', 'integer', Rule::exists((new $kind['type'])->getTable(), 'id')],
      'thumb' => self::THUMB_RULES,
      'locations' => 'nullable|array',
      'locations.*' => 'integer|distinct|exists:inventory_locations,id',
    ];

    foreach ($kind['item']::fields() as $name => $field) {
      $rules[$name] = $field['rules'];

      // Imported links were never validated. Keeping one as it is must not block other changes.
      if ($field['input'] === 'url' && $this->route('id')
        && $this->input($name) === optional($kind['item']::find($this->route('id')))->$name) {
        $rules[$name] = 'nullable|string|max:2048';
      }
    }

    return $rules;
  }

  public function payload(): array
  {
    // Not a column. syncLocations() saves it.
    return Arr::except(parent::payload(), 'locations');
  }

  /**
   * A request without the key keeps the links. An empty value removes them all.
   */
  public function syncLocations(InventoryItem $item): void
  {
    if ($this->has('locations')) {
      $item->locations()->sync($this->validated()['locations'] ?? []);
    }
  }
}
