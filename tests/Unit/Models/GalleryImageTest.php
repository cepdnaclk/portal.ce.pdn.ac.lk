<?php

namespace Tests\Unit\Models;

use App\Domains\Gallery\Models\GalleryImage;
use Tests\TestCase;

class GalleryImageTest extends TestCase
{
  /** @test */
  public function size_urls_point_at_the_gallery_download_route()
  {
    $image = new GalleryImage([
      'disk' => 'public',
      'path' => 'img/gallery/sample.jpg',
    ]);

    $this->assertSame(route('download.gallery', 'sample_thumb.jpg'), $image->getSizeUrl('thumb'));
  }
}
