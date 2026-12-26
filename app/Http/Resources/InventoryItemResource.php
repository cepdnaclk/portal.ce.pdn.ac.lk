<?php

namespace App\Http\Resources;

use App\Domains\Email\Models\ApiKey;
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

    // The price is not public
    if (! $this->hasInventoryKey($request)) {
      unset($fields['price']);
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
      'locations' => InventoryLocationResource::summaries($this->locations),
    ] + $fields + [
      'thumb_url' => $this->thumbUrl(),
      'created_at' => $this->created_at,
      'updated_at' => $this->updated_at,
    ];
  }

  /**
   * Read routes are public and run no key middleware, so look the key up here,
   * once per request.
   */
  private function hasInventoryKey($request): bool
  {
    if (! $request->attributes->has('hasInventoryKey')) {
      $key = $request->header('X-API-KEY');
      $apiKey = $key ? ApiKey::where('key_hash', ApiKey::hashKey($key))->first() : null;

      $request->attributes->set('hasInventoryKey',
        $apiKey !== null && $apiKey->isActive() && $apiKey->portalApp->hasScope('inventory'));
    }

    return $request->attributes->get('hasInventoryKey');
  }
}
