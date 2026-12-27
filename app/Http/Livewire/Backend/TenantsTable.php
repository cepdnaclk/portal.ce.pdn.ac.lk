<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Tenant\Models\Tenant;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;

class TenantsTable extends PersistentStateDataTable
{
  public function builder(): Builder
  {
    return Tenant::query()->withCount(['users', 'roles', 'news', 'events', 'announcements']);
  }

  public function columns(): array
  {
    return [
      Column::make(__('Name'), 'name')
        ->sortable()
        ->searchable(),
      Column::make(__('Slug'), 'slug')
        ->sortable()
        ->searchable(),
      Column::make(__('URL'), 'url')
        ->sortable(),
      Column::make(__('Default'), 'is_default')
        ->sortable()
        ->format(fn($value) => $value
          ? '<span class="badge badge-success">' . e(__('Default')) . '</span>'
          : '<span class="badge badge-secondary">' . e(__('No')) . '</span>')
        ->html(),
      Column::make(__('Assignments'))
        ->label(fn($row) => sprintf(
          '<div>%s: %d</div><div>%s: %d</div><div>%s: %d</div>',
          e(__('Users')),
          $row->users_count,
          e(__('Roles')),
          $row->roles_count,
          e(__('Content')),
          $row->news_count + $row->events_count + $row->announcements_count
        ))
        ->html(),
      Column::make(__('Actions'))
        ->label(fn($row) => view('backend.tenant.includes.actions', [
          'model' => $row,
          'assignmentsCount' => $row->users_count + $row->roles_count + $row->news_count + $row->events_count + $row->announcements_count,
        ])),
    ];
  }
}
