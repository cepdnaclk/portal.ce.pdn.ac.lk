<?php

namespace App\Http\Requests\Inventory;

use App\Domains\Inventory\InventoryKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and update rules for a type of any kind. Permissions are checked by the routes.
 */
class TypeRequest extends FormRequest
{
  const THUMB_RULES = 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048|dimensions:max_width=5000,max_height=5000';

  /** Which InventoryKind model owns the uploaded image. */
  protected $model = 'type';

  public function authorize()
  {
    return true;
  }

  public function rules()
  {
    $class = InventoryKind::get($this->route('kind'))['type'];
    $parentRules = ['nullable', 'integer', Rule::exists((new $class)->getTable(), 'id')];

    // On update, the parent cannot be the type itself or one of its descendants
    if ($id = $this->route('id')) {
      $parentRules[] = Rule::notIn($class::findOrFail($id)->selfAndDescendantIds());
    }

    return [
      'title' => 'required|string|max:255',
      'subtitle' => 'nullable|string|max:255',
      'description' => 'nullable|string|max:16000',
      'parent_id' => $parentRules,
      'thumb' => self::THUMB_RULES,
    ];
  }

  /**
   * Validated data, with an uploaded image replaced by its stored path.
   * Without an upload there is no 'thumb' key, so an edit keeps the image.
   */
  public function payload(): array
  {
    $data = $this->validated();
    unset($data['thumb']);

    if ($this->hasFile('thumb')) {
      $class = InventoryKind::get($this->route('kind'))[$this->model];
      $data['thumb'] = $class::storeThumb($this->file('thumb'));
    }

    return $data;
  }
}
