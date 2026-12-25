<?php

namespace App\Http\Livewire\Backend;

use App\Support\Concerns\ResolvesAvailableTenants;
use App\Domains\ContentManagement\Models\Article;
use App\Http\Livewire\Components\FormatsContentColumns;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class ArticleTable extends PersistentStateDataTable
{
  use FormatsContentColumns;
  use ResolvesAvailableTenants;

  protected string $tenantSortColumn = 'slug';

  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([25, 50, 100, -1])
      ->setDefaultPerPage(25)
      ->setDefaultSort('published_at', 'desc');
  }

  public function columns(): array
  {
    return [
      Column::make('Title', 'title')
        ->searchable(),
      Column::make('Categories')
        ->label(fn($row) => $row->categories_json ? implode(', ', $row->categories_json) : '-'),
      Column::make('Content')
        ->label(fn($row) => $this->excerpt($row->content)),
      Column::make('Enabled', 'enabled')
        ->sortable()
        ->format(fn($value, $row) => view('components.backend.enabled-toggle', ['row' => $row])),
      Column::make('Tenant')
        ->label(fn($row) => $row->tenant?->name ?? '-'),
      $this->authorColumn(),
      Column::make('Published at', 'published_at')
        ->sortable(),
      Column::make('Actions')
        ->label(fn($row) => view('backend.includes.partials.content-actions', [
          'preview' => route('dashboard.article.preview', $row),
          'edit' => route('dashboard.article.edit', $row),
          'gallery' => route('dashboard.article.gallery.index', $row),
          'delete' => route('dashboard.article.delete', $row),
        ])),
    ];
  }

  public function builder(): Builder
  {
    $tenantIds = $this->getAvailableTenantIds();

    if (! $tenantIds) {
      return Article::query()->whereRaw('1 = 0');
    }

    return Article::query()
      ->with(['tenant', 'author'])
      ->when(! auth()->user()->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      })
      ->orderBy('published_at', 'desc');
  }

  public function toggleEnable($articleId)
  {
    $tenantIds = $this->getAvailableTenantIds();
    $article = Article::query()
      ->when(! auth()->user()?->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      })
      ->findOrFail($articleId);
    $article->enabled = ! $article->enabled;
    $article->save();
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
      SelectFilter::make('Enabled')
        ->options([
          '' => 'Any',
          1 => 'Enabled',
          0 => 'Not Enabled',
        ])
        ->filter(fn(Builder $query, $value) => $query->where('enabled', (int) $value === 1)),
    ]);
  }
}
