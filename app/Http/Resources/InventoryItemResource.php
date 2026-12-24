<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InventoryItemResource extends JsonResource
{
  /**
   * Transform the resource into an array. The kind's fields() decide the middle part.
   *
   * @param  \Illuminate\Http\Request  $request
   * @return array
   */
  public function toArray($request)
  {
    $fields = [];
    foreach (array_keys($this->resource::fields()) as $name) {
      $fields[$name] = $this->{$name};
    }

    return [
      'id' => $this->id,
      'code' => $this->inventoryCode(),
      'title' => $this->title,
      'type' => [
        'id' => $this->type->id,
        'code' => $this->type->inventoryCode(),
        'title' => $this->type->title,
      ],
    ] + $fields + [
      'thumb_url' => $this->thumbUrl(),
      'created_at' => $this->created_at,
      'updated_at' => $this->updated_at,
    ];
  }
}
