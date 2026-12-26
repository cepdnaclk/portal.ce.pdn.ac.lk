<?php

namespace App\Domains\Inventory\Models;

use App\Domains\Inventory\Models\Traits\HasThumbnail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * An inventory item. Subclasses define TYPE and fields().
 */
abstract class InventoryItem extends Model
{
  use HasFactory,
    HasThumbnail,
    LogsActivity;

  /** Every field of every kind: name => [label, input]. */
  const FIELDS = [
    'brand' => ['Brand', 'text'],
    'productCode' => ['Product Code', 'text'],
    'formFactor' => ['Form Factor', 'text'],
    'description' => ['Description', 'textarea'],
    'specifications' => ['Specifications', 'textarea'],
    'instructions' => ['Usage Instructions', 'textarea'],
    'datasheet' => ['Datasheet URL', 'url'],
    'datasheetURL' => ['Datasheet URL', 'url'],
    'isElectrical' => ['Electrical Item', 'checkbox'],
    'powerRating' => ['Power Rating (Watts)', 'number'],
    'width' => ['Width (cm)', 'number'],
    'length' => ['Length (cm)', 'number'],
    'height' => ['Height (cm)', 'number'],
    'weight' => ['Weight (g)', 'number'],
    'quantity' => ['Quantity', 'number'],
    'price' => ['Price (LKR)', 'number'],
  ];

  const RULES = [
    'text' => 'nullable|string|max:191',
    'textarea' => 'nullable|string|max:16000',
    'url' => 'nullable|url|max:2048',
    'checkbox' => 'sometimes|boolean',
    'number' => 'nullable|numeric|min:0|max:99999999',
  ];

  protected $casts = [
    'type_id' => 'integer',
    'quantity' => 'integer',
    'price' => 'decimal:2',
    'isElectrical' => 'boolean',
  ];

  protected static function booted()
  {
    // item_id has no foreign key, so the database cannot remove the links
    static::deleted(function ($item) {
      $item->locations()->detach();
    });
  }

  public function getActivitylogOptions(): LogOptions
  {
    return LogOptions::defaults()->logFillable()->logOnlyDirty();
  }

  /**
   * name => ['label' => ..., 'input' => ..., 'rules' => ...]
   */
  abstract public static function fields(): array;

  protected static function defineFields(array $names): array
  {
    $fields = [];

    foreach ($names as $name) {
      [$label, $input] = self::FIELDS[$name];
      $rules = $name === 'quantity' ? 'nullable|integer|min:0|max:2147483647' : self::RULES[$input];
      $fields[$name] = compact('label', 'input', 'rules');
    }

    return $fields;
  }

  public function getFillable()
  {
    return array_merge(['title', 'type_id', 'thumb'], array_keys(static::fields()));
  }

  public function type()
  {
    return $this->belongsTo(static::TYPE, 'type_id');
  }

  public function locations()
  {
    return $this->morphToMany(InventoryLocation::class, 'item', 'inventory_item_locations', 'item_id', 'location_id');
  }

  public function inventoryCode(): string
  {
    return $this->type->inventoryCode() . '/' . $this->id;
  }

  public function thumbUrl(): string
  {
    return $this->thumb ? asset('storage/' . $this->thumb) : $this->type->thumbUrl();
  }

  /**
   * Every word must be in at least one text column, in any order.
   */
  public function scopeSearch($query, string $term)
  {
    $columns = array_keys(array_filter(static::fields(), function ($field) {
      return in_array($field['input'], ['text', 'textarea']);
    }));

    foreach (preg_split('/\s+/', $term, -1, PREG_SPLIT_NO_EMPTY) as $word) {
      // % and _ match themselves. SQLite and MySQL differ on the default escape, so name one.
      $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%';

      $query->where(function ($query) use ($columns, $like) {
        foreach (array_merge(['title'], $columns) as $column) {
          $query->orWhereRaw($query->getQuery()->getGrammar()->wrap($column) . " like ? escape '!'", [$like]);
        }
      });
    }

    return $query;
  }
}