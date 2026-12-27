<?php

namespace App\Http\Livewire\Backend;

use App\Support\Concerns\ResolvesAvailableTenants;
use App\Domains\Taxonomy\Models\Taxonomy;
use App\Domains\Taxonomy\Models\TaxonomyFile as ModelsTaxonomyFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class TaxonomyFileTable extends PersistentStateDataTable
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
      Column::make('File Name (Slug)', 'file_name')->searchable()->sortable(),
      Column::make('Taxonomy')
        ->label(fn($row) => $row->taxonomy
          ? new HtmlString('<a href="' . e(route('dashboard.taxonomy.terms.index', $row->taxonomy)) . '">' . e($row->taxonomy->name) . '</a>')
          : '—'),
      Column::make('Tenant')
        ->label(fn($row) => $row->tenant?->name ?? 'N/A'),
      Column::make('Created by', 'created_by')
        ->sortable()
        ->format(fn($value, $row) => $row->user_created->name ?? 'N/A'),
      Column::make('Updated by', 'updated_by')
        ->sortable()
        ->format(fn($value, $row) => $row->user_updated->name ?? 'N/A'),
      Column::make('Created at', 'created_at')->sortable(),
      Column::make('Updated at', 'updated_at')->sortable(),
      Column::make('Actions')
        ->label(fn($row) => view('backend.taxonomy_file.table-actions', ['row' => $row])),
    ];
  }

  public function builder(): Builder
  {
    $tenantIds = $this->getAvailableTenantIds();

    if (! $tenantIds) {
      return ModelsTaxonomyFile::query()->whereRaw('1 = 0');
    }

    return ModelsTaxonomyFile::query()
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
    ]);
  }
}
