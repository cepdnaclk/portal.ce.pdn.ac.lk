<?php

namespace Tests\Feature\Inventory;

use App\Domains\Auth\Models\Permission;
use App\Domains\Auth\Models\Role;
use App\Domains\Auth\Models\User;
use Database\Seeders\Roles\InventoryRoleSeeder;
use Tests\TestCase;

class InventoryRoleTest extends TestCase
{
  public function test_inventory_manager_can_edit_and_view()
  {
    $user = $this->loginAsInventoryManager();
    $this->assertTrue($user->can('user.access.inventory.editor'));
    $this->assertTrue($user->can('user.access.inventory.viewer'));
    $this->assertFalse($user->can('user.access.taxonomy.data.editor'));
  }

  public function test_seeder_can_run_twice()
  {
    $this->seed(InventoryRoleSeeder::class);
    $this->assertSame(1, Role::where('name', 'Inventory Manager')->count());
    $this->assertSame(3, Permission::where('name', 'like', 'user.access.inventory%')->count());
  }

  public function test_viewer_permission_does_not_grant_editing()
  {
    $user = User::factory()->user()->create();
    $user->givePermissionTo('user.access.inventory.viewer');

    $this->assertTrue($user->can('user.access.inventory.viewer'));
    $this->assertFalse($user->can('user.access.inventory.editor'));
  }
}
