<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Auth\Models\User;
use App\Domains\Tenant\Models\Tenant;
use App\Http\Livewire\Components\PersistentStateDataTable;
use App\Http\Livewire\Components\UserTableColumns;
use Illuminate\Database\Eloquent\Builder;

class TenantAssignedUsersTable extends PersistentStateDataTable
{
  use UserTableColumns;

  public int $tenantId = 0;

  public function mount(Tenant $tenant): void
  {
    $this->tenantId = $tenant->getKey();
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
      ->whereHas('tenants', fn($query) => $query->whereKey($this->tenantId));
  }

  protected function getCookieContextKey(): string
  {
    return 'tenant_' . $this->tenantId;
  }
}
