<?php

namespace Tests\Feature\Backend;

use App\Domains\Auth\Models\User;
use Tests\TestCase;

/**
 * Logs can hold personal data: only super admins may reach the viewer or its API.
 */
class LogViewerTest extends TestCase
{
  private const PATHS = ['/admin/log-viewer', '/admin/log-viewer/api/files', '/admin/log-viewer/api/logs'];

  /** @test */
  public function a_super_admin_can_open_the_log_viewer()
  {
    $this->loginAsAdmin();

    foreach (self::PATHS as $path) {
      $this->getJson($path)->assertOk();
    }
  }

  /** @test */
  public function other_users_are_refused()
  {
    foreach ([User::factory()->user()->create(), User::factory()->admin()->create()] as $user) {
      $this->actingAs($user);

      foreach (self::PATHS as $path) {
        $this->assertNotSame(200, $this->get($path)->status(), $path);
      }
    }
  }

  /** @test */
  public function guests_are_refused()
  {
    foreach (self::PATHS as $path) {
      $this->assertNotSame(200, $this->get($path)->status(), $path);
    }
  }

  /** @test */
  public function only_the_application_logs_are_listed()
  {
    $this->assertSame(['*.log', '**/*.log'], config('log-viewer.include_files'));
  }
}
