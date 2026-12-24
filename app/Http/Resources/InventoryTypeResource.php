<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InventoryTypeResource extends JsonResource
{
  /**
   * Transform the resource into an array.
   *
   * @param  \Illuminate\Http\Request  $request
   * @return array
   */
  public function toArray($request)
  {
    return [
      'id' => $this->id,
      'code' => $this->inventoryCode(),
      'title' => $this->title,
      'subtitle' => $this->subtitle,
      'description' => $this->description,
      'parent_id' => $this->parent_id,
      'thumb_url' => $this->thumbUrl(),
      'created_at' => $this->created_at,
      'updated_at' => $this->updated_at,
    ];
  }
}
