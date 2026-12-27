<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Auth\Models\Role;
use App\Domains\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Rappasoft\LaravelLivewireTables\Views\Column;

/**
 * Class RolesTable.
 */
class RolesTable extends PersistentStateDataTable
{
  /**
   * @return Builder
   */
  public function builder(): Builder
  {
    return Role::with('permissions:id,name,description')
      ->withCount('users');
  }

  public function columns(): array
  {
    return [
      Column::make(__('Type'), 'type')
        ->sortable()
        ->format(fn($value) => [
          User::TYPE_ADMIN => __('Administrator'),
          User::TYPE_USER => __('User'),
        ][$value] ?? 'N/A'),
      Column::make(__('Name'), 'name')
        ->sortable()
        ->searchable(fn(Builder $query, $term) => $query->search($term)),
      Column::make(__('Permissions'))
        ->label(fn($row) => $row->permissions_label)
        ->html(),
      // users_count is not a column of the table, so it needs its own sort.
      Column::make(__('Number of Users'))
        ->label(fn($row) => $row->users_count)
        ->sortable(fn(Builder $query, string $direction) => $query->orderBy('users_count', $direction)),
      Column::make(__('Actions'))
        ->label(fn($row) => view('backend.auth.role.includes.actions', ['model' => $row])),
    ];
  }
}
