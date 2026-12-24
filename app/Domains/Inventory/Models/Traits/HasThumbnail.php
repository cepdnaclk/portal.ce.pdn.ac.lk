<?php

namespace App\Domains\Inventory\Models\Traits;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

trait HasThumbnail
{
  public static function bootHasThumbnail()
  {
    static::deleted(function ($model) {
      $model->deleteUnusedThumb($model->getOriginal('thumb'));
    });

    static::updated(function ($model) {
      if ($model->wasChanged('thumb')) {
        $model->deleteUnusedThumb($model->getOriginal('thumb'));
      }
    });
  }

  public static function storeThumb(UploadedFile $file): string
  {
    $path = 'inventory/' . (new static)->getTable() . '/' . $file->hashName();
    $image = Image::make($file);

    // Phone photos are stored sideways with an EXIF tag, which re-encoding drops
    if (function_exists('exif_read_data')) {
      $image->orientate();
    }

    Storage::disk('public')->put($path, (string) $image->fit(360, 360)->encode());

    return $path;
  }

  /**
   * Many rows can share one image file, so keep it while any row still uses it.
   */
  protected function deleteUnusedThumb(?string $path): void
  {
    if ($path && ! $this->newQuery()->where('thumb', $path)->exists()) {
      Storage::disk('public')->delete($path);
    }
  }
}