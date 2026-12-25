<?php

namespace App\Http\Livewire\Backend;

use App\Support\Concerns\ResolvesAvailableTenants;
use App\Domains\ContentManagement\Models\News;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Livewire\Components\FormatsContentColumns;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class NewsTable extends PersistentStateDataTable
{
  use FormatsContentColumns;
  use ResolvesAvailableTenants;

  protected string $tenantSortColumn = 'slug';

  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([5, 10, 20, 50, -1])
      ->setDefaultPerPage(10)
      ->setDefaultSort('published_at', 'desc');
  }

  public function columns(): array
  {
    return [
      Column::make('Title', 'title')
        ->searchable(),
      Column::make('Image')
        ->label(fn($row) => '<img class="mt-1" src="' . e($row->thumbURL()) . '" alt="Image" style="max-width: 200px; max-height: 200px;" />')
        ->html(),
      Column::make('Description')
        ->label(fn($row) => $this->excerpt($row->description)),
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
          'preview' => route('dashboard.news.preview', $row),
          'edit' => route('dashboard.news.edit', $row),
          'gallery' => route('dashboard.news.gallery.index', $row),
          'delete' => route('dashboard.news.delete', $row),
        ])),
    ];
  }

  public function builder(): Builder
  {
    $tenantIds = $this->getAvailableTenantIds();

    if (! $tenantIds) {
      // No news items if no access to any tenant
      return News::query()->whereRaw('1 = 0');
    }

    return News::query()
      ->with(['tenant', 'author'])
      ->when(!auth()->user()->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      })
      ->orderBy('published_at', 'desc');
  }

  public function toggleEnable($newsId)
  {
    $tenantIds = $this->getAvailableTenantIds();
    $news = News::query()
      ->when(! auth()->user()?->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      })
      ->findOrFail($newsId);
    $news->enabled = !$news->enabled;
    $news->save();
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
