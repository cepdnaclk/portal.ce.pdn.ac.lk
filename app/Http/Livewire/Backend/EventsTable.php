<?php

namespace App\Http\Livewire\Backend;

use App\Support\Concerns\ResolvesAvailableTenants;
use App\Domains\ContentManagement\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Livewire\Components\FormatsContentColumns;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class EventsTable extends PersistentStateDataTable
{
  use FormatsContentColumns;
  use ResolvesAvailableTenants;

  protected string $tenantSortColumn = 'slug';

  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([5, 10, 20, 50, -1])
      ->setDefaultPerPage(10);
  }

  public function columns(): array
  {
    return [
      Column::make('Title', 'title')
        ->sortable()
        ->searchable(),
      Column::make('Image')
        ->label(fn($row) => '<img class="mt-1" src="' . e($row->thumbURL()) . '" alt="Image preview" style="max-width: 135px; max-height: 135px;" />')
        ->html(),
      Column::make('Description')
        ->label(fn($row) => sprintf(
          '<div>%s</div><br /><a href="%s" target="_blank">%s</a>',
          e($this->excerpt($row->description)),
          e($row->link_url),
          e($row->link_caption)
        ))
        ->html(),
      Column::make('Enabled', 'enabled')
        ->sortable()
        ->format(fn($value, $row) => view('components.backend.enabled-toggle', ['row' => $row])),
      Column::make('Tenant')
        ->label(fn($row) => $row->tenant?->name ?? '-'),
      Column::make('Time')
        ->label(function ($row) {
          $time = ($row->start_at && $row->end_at ? 'From: ' : 'On: ') . e($row->start_at);

          return $row->end_at ? $time . '<br> To: ' . e($row->end_at) : $time;
        })
        ->html(),
      Column::make('Location', 'location')
        ->searchable()
        ->format(fn($value) => '<div class="custom-width-1" style="width: 75px;">' . e($value) . '</div>')
        ->html(),
      $this->authorColumn(),
      Column::make('Actions')
        ->label(fn($row) => view('backend.includes.partials.content-actions', [
          'preview' => route('dashboard.event.preview', $row),
          'edit' => route('dashboard.event.edit', $row),
          'gallery' => route('dashboard.event.gallery.index', $row),
          'delete' => route('dashboard.event.delete', $row),
        ])),
    ];
  }

  public function builder(): Builder
  {
    $tenantIds = $this->getAvailableTenantIds();

    if (! $tenantIds) {
      // No events if no access to any tenant
      return Event::query()->whereRaw('1 = 0');
    }

    return Event::query()
      ->with(['tenant', 'author'])
      ->when(! auth()->user()?->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      })
      ->orderBy('created_at', 'desc');
  }

  public function toggleEnable($eventId)
  {
    $tenantIds = $this->getAvailableTenantIds();
    $event = Event::query()
      ->when(! auth()->user()?->hasAllAccess(), function ($query) use ($tenantIds) {
        $query->whereIn('tenant_id', $tenantIds);
      })
      ->findOrFail($eventId);
    $event->enabled = !$event->enabled;
    $event->save();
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
      SelectFilter::make('Status')
        ->options([
          '' => 'Any',
          1 => 'Upcoming',
          0 => 'Past',
        ])
        ->filter(fn(Builder $query, $value) => (int) $value === 1 ? $query->getUpcomingEvents() : $query->getPastEvents()),
      SelectFilter::make('Event Type')
        ->options(array_merge(['' => 'Any'], Event::eventTypeMap()))
        ->filter(fn(Builder $query, $value) => $query->where('event_type', 'LIKE', "%\"$value\"%")),
    ]);
  }
}
