<?php

namespace Tests\Feature\Upgrade;

use App\Domains\ContentManagement\Models\News;
use App\Domains\Gallery\Models\GalleryImage;
use App\Domains\Gallery\Services\GalleryService;
use App\Domains\Taxonomy\Models\TaxonomyFile;
use App\Domains\Taxonomy\Models\TaxonomyPage;
use App\Domains\Tenant\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

/**
 * Flysystem 3 returns false on a failed write where Flysystem 1 raised an error,
 * and no longer accepts a null path.
 * A directory in place of the target file makes the real disk fail the write.
 */
class StorageTest extends TestCase
{
  use RefreshDatabase;

  /** @test */
  public function a_failed_taxonomy_file_upload_is_not_saved(): void
  {
    Storage::fake('public');
    Storage::disk('public')->makeDirectory('taxonomy_files/notes.pdf');
    $this->loginAsAdmin();

    $response = $this->post(route('dashboard.taxonomy-files.store'), [
      'file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
      'file_name' => 'notes',
      'tenant_id' => Tenant::defaultId(),
    ]);

    $response->assertStatus(500);
    $this->assertDatabaseMissing('taxonomy_files', ['file_name' => 'notes']);
  }

  /** @test */
  public function a_failed_taxonomy_file_replacement_keeps_the_record(): void
  {
    Storage::fake('public');
    Storage::disk('public')->makeDirectory('taxonomy_files/notes.pdf');
    $this->loginAsAdmin();
    $file = TaxonomyFile::factory()->create(['tenant_id' => Tenant::defaultId()]);

    $response = $this->put(route('dashboard.taxonomy-files.update', $file), [
      'file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
      'file_name' => 'notes',
      'tenant_id' => Tenant::defaultId(),
    ]);

    $response->assertStatus(500);
    $this->assertSame($file->file_path, $file->fresh()->file_path);
  }

  /** @test */
  public function a_failed_gallery_upload_creates_no_image(): void
  {
    $disk = Mockery::mock();
    $disk->shouldReceive('put')->andReturn(false);
    $disk->shouldReceive('exists')->andReturn(false);
    Storage::set('public', $disk);
    $news = News::factory()->create();
    $message = null;

    try {
      (new GalleryService())->uploadImages($news, [UploadedFile::fake()->image('a.jpg', 400, 400)]);
    } catch (\Exception $e) {
      $message = $e->getMessage();
    }

    $this->assertSame('Failed to store gallery image.', $message);
    $this->assertDatabaseCount('gallery_images', 0);
  }

  /** @test */
  public function a_failed_gallery_resize_is_reported(): void
  {
    Storage::fake('public');
    $image = GalleryImage::factory()->create();
    Storage::disk('public')->put($image->path, UploadedFile::fake()->image('a.jpg', 400, 400)->getContent());
    Storage::disk('public')->makeDirectory($image->getSizePath('thumb'));

    $this->expectException(\RuntimeException::class);

    (new GalleryService())->generateImageSizes($image);
  }

  /** @test */
  public function a_taxonomy_page_can_be_deleted(): void
  {
    $this->loginAsAdmin();
    $page = TaxonomyPage::factory()->create();

    $response = $this->delete(route('dashboard.taxonomy-pages.destroy', $page));

    $response->assertRedirect(route('dashboard.taxonomy-pages.index'));
    $this->assertModelMissing($page);
  }

  /** @test */
  public function a_replaced_taxonomy_file_is_deleted_only_after_the_new_one_is_stored(): void
  {
    Storage::fake('public');
    $this->loginAsAdmin();
    $file = TaxonomyFile::factory()->create(['tenant_id' => Tenant::defaultId(), 'file_path' => 'taxonomy_files/old.pdf']);
    Storage::disk('public')->put('taxonomy_files/old.pdf', 'old');
    Storage::disk('public')->makeDirectory('taxonomy_files/blocked.pdf');

    $replace = fn(string $name) => $this->put(route('dashboard.taxonomy-files.update', $file), [
      'file' => UploadedFile::fake()->create('new.pdf', 10, 'application/pdf'),
      'file_name' => $name,
      'tenant_id' => Tenant::defaultId(),
    ]);

    $replace('blocked')->assertStatus(500);
    Storage::disk('public')->assertExists('taxonomy_files/old.pdf');

    $replace('new')->assertRedirect();
    Storage::disk('public')->assertExists('taxonomy_files/new.pdf');
    Storage::disk('public')->assertMissing('taxonomy_files/old.pdf');

    // The same name is written in place and must survive.
    $replace('new')->assertRedirect();
    Storage::disk('public')->assertExists('taxonomy_files/new.pdf');
  }
}
