<?php

namespace App\Http\Livewire\Backend;

use App\Http\Livewire\Components\KeepsTableState;
use App\Support\Concerns\ResolvesAvailableTenants;
use App\Domains\Taxonomy\Models\Taxonomy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class TaxonomyTable extends DataTableComponent
{
  use KeepsTableState, ResolvesAvailableTenants;

  protected string $tenantSortColumn = 'slug';

  public function configure(): void
  {
    $this->setPrimaryKey('id')
      ->setSingleSortingDisabled()
      ->setColumnSelectDisabled()
      ->setAdditionalSelects('taxonomies.*')
      ->setPerPageAccepted([10, 25, 50, 100, -1])
      ->setDefaultPerPage(25)
      ->setDefaultSort('created_at', 'desc');
  }

  public function columns(): array
  {
    return [
      Column::make("Code", "code")
        ->searchable()->sortable(),
      Column::make("Name", "name")
        ->searchable()->sortable(),
      Column::make("Tenant")
        ->label(fn($row) => $row->tenant?->name ?? 'N/A'),
      Column::make("Created by", "created_by")
        ->sortable()
        ->format(fn($value, $row) => $row->user_created->name ?? 'N/A'),
      Column::make("Updated by", "updated_by")
        ->sortable()
        ->format(fn($value, $row) => $row->user_updated->name ?? 'N/A'),
      Column::make("Created at", "created_at")
        ->sortable(),
      Column::make("Updated at", "updated_at")
        ->sortable(),
      Column::make("API")
        ->label(fn($row) => $row->visibility
          ? new HtmlString('<a target="_blank" href="' . e(route('api.v2.taxonomy.get_taxonomy', [
            'taxonomy_code' => $row->code,
            'tenant_slug' => $row->tenant?->slug,
          ])) . '">/' . e($row->code) . '</a>')
          : new HtmlString('<span>-</span>')),
      Column::make("Actions")
        ->label(fn($row) => view('backend.taxonomy.table-actions', ['row' => $row]))
    ];
  }

  public function builder(): Builder
  {
    $tenantIds = $this->getAvailableTenantIds();

    if (! $tenantIds) {
      return Taxonomy::query()->whereRaw('1 = 0');
    }

    return Taxonomy::query()
      ->with('tenant')
      ->when(! auth()->user()?->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      })
      ->with('user');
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

    return array_merge($filters, [
      SelectFilter::make('Visible to public', 'visibility')
        ->options([
          '' => 'Any',
          1 => 'Visible',
          2 => 'Hidden',
        ])
        ->filter(function (Builder $query, $visible) {
          if ((string) $visible === '1') {
            $query->where('visibility', true);
          } elseif ((string) $visible === '2') {
            $query->where('visibility', 0);
          }
        }),
    ]);
  }
}
