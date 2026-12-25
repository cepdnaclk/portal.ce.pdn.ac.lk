<?php

namespace App\Domains\Inventory\Models\Traits;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\AutoEncoder;
use Intervention\Image\ImageManager;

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

    // Reading also turns phone photos upright. Only the first frame of an animated
    // GIF is read, because decoding every frame could use up the memory.
    $image = ImageManager::gd(decodeAnimation: false)->read($file)->cover(360, 360);

    $stored = Storage::disk('public')->put($path, (string) $image->encode(new AutoEncoder(quality: 90)));
    throw_unless($stored, \RuntimeException::class, 'Failed to store inventory image.');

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