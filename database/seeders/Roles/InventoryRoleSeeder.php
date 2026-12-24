<?php

namespace Database\Seeders\Roles;

use App\Domains\Auth\Models\Permission;
use App\Domains\Auth\Models\Role;
use App\Domains\Auth\Models\User;
use Illuminate\Database\Seeder;

/**
 * Safe to run repeatedly, also on production: rows are matched by name or email only.
 */
class InventoryRoleSeeder extends Seeder
{
  /**
   * Run the database seeds.
   *
   * @return void
   */
  public function run()
  {
    // Create Permissions -------------------------------------
    $parent = Permission::firstOrCreate(
      ['name' => 'user.access.inventory'],
      ['type' => User::TYPE_USER, 'description' => 'All Inventory Permissions']
    );

    foreach (['editor' => 'Editor', 'viewer' => 'Viewer'] as $key => $label) {
      $parent->children()->save(Permission::firstOrCreate(
        ['name' => "user.access.inventory.{$key}"],
        ['type' => User::TYPE_USER, 'description' => "Inventory {$label} Permission"]
      ));
    }

    // Create Roles and assign Permissions --------------------
    $managerRole = Role::firstOrCreate(
      ['name' => 'Inventory Manager'],
      ['type' => User::TYPE_USER]
    );

    Role::findByName('Administrator')->givePermissionTo('user.access.inventory');
    $managerRole->givePermissionTo('user.access.inventory');

    // Assign Roles into Users --------------------------------
    if (app()->environment(['local', 'testing'])) {
      // Only for the local and testings
      $user = User::firstOrCreate(
        ['email' => env('SEED_INVENTORY_MANAGER_EMAIL', 'inventory.manager@portal.ce.pdn.ac.lk')],
        [
          'type' => User::TYPE_USER,
          'name' => 'Inventory Manager User',
          'password' => env('SEED_INVENTORY_MANAGER_PASSWORD', 'inventory-manager'),
          'email_verified_at' => now(),
          'active' => true,
        ]
      );

      $user->assignRole('Inventory Manager');
    }
  }
}
