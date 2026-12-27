<?php

namespace App\Http\Livewire\Backend;

use App\Support\Concerns\ResolvesAvailableTenants;
use App\Domains\Taxonomy\Models\Taxonomy;
use App\Domains\Taxonomy\Models\TaxonomyList;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class TaxonomyListTable extends PersistentStateDataTable
{
  use ResolvesAvailableTenants;

  protected string $tenantSortColumn = 'slug';

  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([10, 25, 50, 100, -1])
      ->setDefaultPerPage(100)
      ->setDefaultSort('created_at', 'desc');
  }

  public function columns(): array
  {
    return [
      Column::make('Name', 'name')->searchable()->sortable(),
      Column::make('Taxonomy')
        ->sortable(fn(Builder $query, string $direction) => $query->orderBy(
          Taxonomy::select('name')->whereColumn('taxonomies.id', 'taxonomy_lists.taxonomy_id'),
          $direction
        ))
        ->label(fn($row) => $row->taxonomy?->name ?? '—'),
      Column::make('Tenant')
        ->label(fn($row) => $row->tenant?->name ?? 'N/A'),
      Column::make('Data Type', 'data_type')
        ->sortable()
        ->format(fn($value) => TaxonomyList::DATA_TYPE_LABELS[$value] ?? ucfirst($value)),
      Column::make('Items', 'items')->format(fn($value) => is_array($value) ? count($value) : 0),
      Column::make('Created at', 'created_at')
        ->sortable()
        ->format(fn($value) => optional($value)->format('Y-m-d H:i')),
      Column::make('Updated at', 'updated_at')
        ->sortable()
        ->format(fn($value) => optional($value)->format('Y-m-d H:i')),
      Column::make('Actions')
        ->label(fn($row) => view('backend.taxonomy_list.table-actions', ['row' => $row])),
    ];
  }

  public function builder(): Builder
  {
    $tenantIds = $this->getAvailableTenantIds();

    if (! $tenantIds) {
      return TaxonomyList::query()->whereRaw('1 = 0');
    }

    return TaxonomyList::query()
      ->with('taxonomy')
      ->with('tenant')
      ->when(! auth()->user()?->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      });
  }

  public function filters(): array
  {
    $tenants = $this->getAvailableTenants();
    $taxonomy = [];

    foreach (Taxonomy::query()->whereIn('tenant_id', $this->getAvailableTenantIds())->get() as $value) {
      $taxonomy[$value->id] = $value->name;
    }

    $filters = [];

    if ($tenants->count() > 1) {
      $filters[] = SelectFilter::make('Tenant')
        ->options(['' => 'Any'] + $tenants->pluck('name', 'id')->toArray())
        ->filter(fn(Builder $query, $value) => $query->where('tenant_id', $value));
    }

    return array_merge($filters, [
      SelectFilter::make('Taxonomy', 'taxonomy_id')
        ->options($taxonomy)
        ->filter(fn(Builder $query, $value) => $query->where('taxonomy_id', $value)),
      SelectFilter::make('Data Type')
        ->options(['' => 'All Types'] + TaxonomyList::DATA_TYPE_LABELS)
        ->filter(fn(Builder $query, $value) => $query->where('data_type', $value)),
    ]);
  }
}
