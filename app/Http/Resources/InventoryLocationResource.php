<?php

namespace App\Http\Resources;

use App\Domains\Inventory\Models\InventoryLocation;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class InventoryLocationResource extends JsonResource
{
  /** kind => items. Only the detail endpoint sets it. */
  public $itemsByKind;

  /**
   * The short form of each location, as listed on an item.
   */
  public static function summaries(Collection $locations): array
  {
    return $locations->map(function (InventoryLocation $location) {
      return ['id' => $location->id, 'title' => $location->title, 'path' => $location->fullTitle()];
    })->values()->all();
  }

  /**
   * Transform the resource into an array.
   *
   * @param  \Illuminate\Http\Request  $request
   * @return array
   */
  public function toArray($request)
  {
    $data = [
      'id' => $this->id,
      'title' => $this->title,
      'path' => $this->fullTitle(),
      'parent_id' => $this->parent_id,
      'created_at' => $this->created_at,
      'updated_at' => $this->updated_at,
    ];

    if ($this->itemsByKind !== null) {
      $data['items'] = [];

      // No price here, whoever asks
      foreach ($this->itemsByKind as $kind => $items) {
        foreach ($items as $item) {
          $data['items'][] = [
            'kind' => $kind,
            'id' => $item->id,
            'code' => $item->inventoryCode(),
            'title' => $item->title,
            'locations' => self::summaries($item->locations),
          ];
        }
      }
    }

    return $data;
  }
}
