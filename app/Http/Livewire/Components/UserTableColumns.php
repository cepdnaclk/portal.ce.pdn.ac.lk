<?php

namespace App\Http\Livewire\Components;

use App\Domains\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

/**
 * Columns and filters shared by the tables that list users.
 */
trait UserTableColumns
{
  public function columns(): array
  {
    return [
      Column::make(__('Type'), 'type')
        ->sortable()
        ->format(fn($value, $row) => view('backend.auth.user.includes.type', ['user' => $row])),
      Column::make(__('Name'), 'name')
        ->sortable()
        ->searchable(fn(Builder $query, $term) => $query->search($term)),
      Column::make(__('E-mail'), 'email')
        ->sortable()
        ->format(fn($value) => sprintf('<a href="mailto:%s">%s</a>', e($value), e($value)))
        ->html(),
      Column::make(__('Verified'), 'email_verified_at')
        ->sortable()
        ->format(fn($value, $row) => view('backend.auth.user.includes.verified', ['user' => $row])),
      Column::make(__('Roles'))
        ->label(fn($row) => view('backend.auth.role.includes.badges', ['roles' => $row->roles])),
      Column::make(__('Additional Permissions'))
        ->label(fn($row) => $row->permissions_label)
        ->html(),
      Column::make(__('Actions'))
        ->label(fn($row) => view('backend.auth.user.includes.actions', ['user' => $row])),
    ];
  }

  public function filters(): array
  {
    return [$this->typeFilter(), ...$this->yesNoFilters()];
  }

  protected function typeFilter(): SelectFilter
  {
    return SelectFilter::make('User Type', 'type')
      ->options([
        '' => 'Any',
        User::TYPE_ADMIN => 'Administrators',
        User::TYPE_USER => 'Users',
      ])
      ->filter(fn(Builder $query, $value) => $query->where('type', $value));
  }

  protected function yesNoFilters(): array
  {
    $options = [
      '' => 'Any',
      'yes' => 'Yes',
      'no' => 'No',
    ];

    return [
      SelectFilter::make('Active')
        ->options($options)
        ->filter(fn(Builder $query, $value) => $query->where('active', $value === 'yes')),
      SelectFilter::make('E-mail Verified', 'verified')
        ->options($options)
        ->filter(fn(Builder $query, $value) => $value === 'yes' ? $query->whereNotNull('email_verified_at') : $query->whereNull('email_verified_at')),
    ];
  }
}
