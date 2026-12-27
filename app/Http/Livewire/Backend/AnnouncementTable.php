<?php

namespace App\Http\Livewire\Backend;

use App\Http\Livewire\Components\KeepsTableState;
use App\Support\Concerns\ResolvesAvailableTenants;
use App\Domains\Announcement\Models\Announcement;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class AnnouncementTable extends DataTableComponent
{
  use KeepsTableState, ResolvesAvailableTenants;

  protected string $tenantSortColumn = 'slug';

  public function configure(): void
  {
    $this->setPrimaryKey('id')
      ->setSingleSortingDisabled()
      ->setColumnSelectDisabled()
      // Row actions and formatters need the id and other columns that are not shown.
      ->setAdditionalSelects('announcements.*')
      ->setPerPageAccepted([25, 50, 100, -1])
      ->setDefaultSort('starts_at', 'desc');
  }

  public function columns(): array
  {
    $canEdit = fn() => auth()->user()->hasAllAccess()
      || auth()->user()->hasPermissionTo('user.access.editor.announcements');

    return [
      Column::make("Display", "area")
        ->sortable()
        ->format(fn($value) => match ($value) {
          Announcement::TYPE_FRONTEND => 'Frontend',
          Announcement::TYPE_BACKEND => 'Backend',
          default => 'Both',
        }),
      Column::make("Type", "type")
        ->format(function ($value) {
          [$icon, $class] = [
            'info' => ['fa-info-circle', 'text-info'],
            'danger' => ['fa-exclamation-circle', 'text-danger'],
            'warning' => ['fa-exclamation-triangle', 'text-warning'],
            'success' => ['fa-check-circle', 'text-success'],
          ][$value] ?? ['fa-circle', 'text-secondary'];
          $label = e(Announcement::types()[$value] ?? 'Unknown');

          return "<i class=\"fas {$icon} {$class}\" title=\"{$label}\" aria-label=\"{$label}\"></i>";
        })
        ->html(),
      Column::make("Message", "message")
        ->searchable(),
      Column::make("Enabled", "enabled")
        ->sortable()
        ->format(fn($value, $row) => view('backend.announcements.enabled-toggle', ['row' => $row, 'canEdit' => $canEdit()])),
      Column::make("Tenant")
        ->label(fn($row) => $row->tenant?->name ?? '-'),
      Column::make("Start", "starts_at")
        ->sortable(),
      Column::make("End", "ends_at")
        ->sortable(),
      Column::make("Actions")
        ->label(fn($row) => $canEdit() ? view('backend.includes.partials.table-actions', [
          'edit' => route('dashboard.announcements.edit', $row),
          'delete' => route('dashboard.announcements.delete', $row),
        ]) : ''),
    ];
  }

  public function builder(): Builder
  {
    $tenantIds = $this->getAvailableTenantIds();

    if (! $tenantIds) {
      return Announcement::query()->whereRaw('1 = 0');
    }

    return Announcement::query()
      ->with('tenant')
      ->when(! auth()->user()?->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      });
  }

  public function toggleEnable($announcementId)
  {
    abort_unless(auth()->user()?->can('user.access.editor.announcements'), 403);

    $tenantIds = $this->getAvailableTenantIds();
    $announcement = Announcement::query()
      ->when(! auth()->user()?->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      })
      ->findOrFail($announcementId);
    $announcement->enabled = !$announcement->enabled;
    $announcement->save();
  }

  public function filters(): array
  {
    $tenants = $this->getAvailableTenants();
    $filters = [];

    if ($tenants->count() > 1) {
      $filters[] = SelectFilter::make('Tenant')
        ->options(['' => 'Any'] + $tenants->pluck('name', 'id')->toArray())
        ->filter(fn(Builder $query, $value) => $query->where('tenant_id', $value));
    }

    $type = ["" => "Any"];
    foreach (Announcement::types() as $key => $value) {
      $type[$key] = $value;
    }
    $area = [];
    foreach (Announcement::areas() as $key => $value) {
      $area[$key] = $value;
    }


    return array_merge($filters, [
      SelectFilter::make('Display Area', 'area')
        ->options($area)
        ->filter(fn(Builder $query, $value) => $query->forArea($value)),
      SelectFilter::make('Type')
        ->options($type)
        ->filter(fn(Builder $query, $value) => $query->where('type', $value)),
    ]);
  }
}
