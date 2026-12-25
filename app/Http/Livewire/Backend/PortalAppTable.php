<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Email\Models\PortalApp;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class PortalAppTable extends PersistentStateDataTable
{
  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([5, 10, 25, 50, -1])
      ->setDefaultPerPage(10)
      ->setDefaultSort('name', 'asc');
  }

  public function columns(): array
  {
    return [
      Column::make(__('Name'), 'name')
        ->searchable()
        ->sortable(),
      Column::make(__('Status'), 'status')
        ->sortable()
        ->format(fn($value) => sprintf(
          '<span class="badge bg-%s">%s</span>',
          $value === PortalApp::STATUS_ACTIVE ? 'success' : 'secondary',
          e(ucfirst($value))
        ))
        ->html(),
      Column::make(__('Scopes'))
        ->label(fn($row) => collect($row->scopes)
          ->map(fn($scope) => '<span class="badge bg-info">' . e(__(PortalApp::SCOPES[$scope] ?? $scope)) . '</span>')
          ->join(' ') ?: '<span class="text-muted">' . e(__('None')) . '</span>')
        ->html(),
      Column::make(__('API Keys'))
        ->label(fn($row) => sprintf(
          '<div>%s: %d</div><div>%s: %d</div><div>%s: %d</div>',
          e(__('Active')),
          $row->active_keys_count,
          e(__('Expired')),
          $row->expired_keys_count,
          e(__('Revoked')),
          $row->revoked_keys_count
        ))
        ->html(),
      Column::make(__('Actions'))
        ->label(fn($row) => view('backend.portal-apps.table-actions', ['row' => $row])),
    ];
  }

  public function builder(): Builder
  {
    return PortalApp::query()
      ->withCount(['activeKeys', 'expiredKeys', 'revokedKeys']);
  }

  public function filters(): array
  {
    return [
      SelectFilter::make(__('Status'), 'status')
        ->options([
          '' => __('Any'),
          PortalApp::STATUS_ACTIVE => __('Active'),
          PortalApp::STATUS_REVOKED => __('Revoked'),
        ])
        ->filter(fn(Builder $query, $value) => $query->where('status', $value)),
    ];
  }

  public function toggleStatus($portalAppId)
  {
    abort_unless(auth()->user()?->can('user.access.services.apps'), 403);

    $portalApp = PortalApp::query()->findOrFail($portalAppId);
    $portalApp->status = $portalApp->status === PortalApp::STATUS_ACTIVE
      ? PortalApp::STATUS_REVOKED
      : PortalApp::STATUS_ACTIVE;
    $portalApp->save();
  }
}
