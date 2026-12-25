<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Auth\Models\Role;
use App\Domains\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Livewire\Components\PersistentStateDataTable;
use App\Http\Livewire\Components\UserTableColumns;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

/**
 * Class UsersTable.
 */
class UsersTable extends PersistentStateDataTable
{
  use UserTableColumns;

  /**
   * @var
   */
  public $status;

  /**
   * @param  string  $status
   */
  public function mount($status = 'active'): void
  {
    $this->status = $status;
  }

  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([10, 25, 50, 100, -1])
      ->setDefaultPerPage(25);
  }

  /**
   * @return Builder
   */
  public function builder(): Builder
  {
    $query = User::with('roles', 'twoFactorAuth')->withCount('twoFactorAuth');

    if ($this->status === 'deleted') {
      return $query->onlyTrashed();
    }

    return $this->status === 'deactivated' ? $query->onlyDeactivated() : $query->onlyActive();
  }

  /**
   * @return array
   */
  public function filters(): array
  {
    $roles = Role::query()->orderBy('name')->pluck('name', 'id')->toArray();

    return [
      $this->typeFilter(),
      SelectFilter::make('Role')
        ->options(['' => 'Any'] + $roles)
        ->filter(fn(Builder $query, $value) => $query->whereHas('roles', fn($roleQuery) => $roleQuery->whereKey($value))),
      ...$this->yesNoFilters(),
    ];
  }
}
