<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Taxonomy\Models\TaxonomyTerm;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class TaxonomyTermTable extends PersistentStateDataTable
{
  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([10, 25, 50, 100, -1])
      ->setDefaultPerPage(100)
      ->setDefaultSort('code', 'asc');
  }

  public $taxonomy;

  public function mount($taxonomy)
  {
    $this->taxonomy = $taxonomy;
  }

  protected function getCookieContextKey(): string
  {
    return (string) ($this->taxonomy->id ?? 'unknown');
  }

  public function columns(): array
  {
    return [
      Column::make("Name", "name")
        ->searchable()->sortable(),
      Column::make("Code", "code")
        ->searchable()->sortable(),
      Column::make("Taxonomy Parent", "parent_id")
        ->format(fn($value, $row) => $value !== null
          ? new HtmlString('<a href="?table-filters[taxonomy_term]=' . e($row->parent->id) . '" class="text-decoration-none">' . e($row->parent->name) . '</a>')
          : 'N/A'),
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
        ->label(fn($row) => $row->taxonomy->visibility
          ? new HtmlString('<a target="_blank" href="' . e(route('api.v2.taxonomy.get_term', [
            'tenant_slug' => $row->taxonomy->tenant?->slug,
            'term_code' => $row->code,
          ])) . '">/' . e($row->code) . '</a>')
          : new HtmlString('<span>-</span>')),
      Column::make("Actions")
        ->label(fn($row) => view('backend.taxonomy.terms.table-actions', ['row' => $row]))
    ];
  }

  public function builder(): Builder
  {
    return TaxonomyTerm::query()
      ->where('taxonomy_id', $this->taxonomy->id)
      ->with('user')
      // Keep the terms of one parent together until the user picks a sort.
      ->when(! $this->hasSorts(), fn($query) => $query->orderBy('parent_id'));
  }

  public function filters(): array
  {
    $terms = [];
    foreach (
      TaxonomyTerm::query()
        ->where('taxonomy_id', $this->taxonomy->id)->get() as $key => $value
    ) {
      $terms[$value->id] = $value->name;
    };

    return [
      // Grouped, so the OR cannot escape the taxonomy and search conditions.
      SelectFilter::make('Taxonomy Term')
        ->options($terms)
        ->filter(fn(Builder $query, $value) => $query->where(
          fn($query) => $query->where('parent_id', $value)->orWhere('id', $value)
        )),
    ];
  }
}
