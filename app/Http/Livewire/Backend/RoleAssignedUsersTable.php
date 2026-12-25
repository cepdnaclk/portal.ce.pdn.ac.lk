<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Auth\Models\Role;
use App\Domains\Auth\Models\User;
use App\Http\Livewire\Components\PersistentStateDataTable;
use App\Http\Livewire\Components\UserTableColumns;
use Illuminate\Database\Eloquent\Builder;

class RoleAssignedUsersTable extends PersistentStateDataTable
{
  use UserTableColumns;

  public int $roleId = 0;

  public function mount(Role $role): void
  {
    $this->roleId = $role->getKey();
  }

  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([10, 25, 50, 100, -1])
      ->setDefaultPerPage(25);
  }

  public function builder(): Builder
  {
    return User::with('roles', 'twoFactorAuth')->withCount('twoFactorAuth')
      ->whereHas('roles', fn($query) => $query->whereKey($this->roleId));
  }

  protected function getCookieContextKey(): string
  {
    return 'role_' . $this->roleId;
  }
}
