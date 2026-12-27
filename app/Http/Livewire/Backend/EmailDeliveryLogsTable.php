<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Email\Models\EmailDeliveryLog;
use App\Domains\Email\Models\PortalApp;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class EmailDeliveryLogsTable extends PersistentStateDataTable
{
  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([10, 20, 50, 100, -1])
      ->setDefaultPerPage(20)
      ->setDefaultSort('created_at', 'desc');
  }

  public function columns(): array
  {
    return [
      Column::make(__('ID'), 'id')
        ->searchable()
        ->sortable()
        ->format(fn($value) => '<span class="text-monospace">' . e($value) . '</span>')
        ->html(),
      Column::make(__('Portal App'), 'portal_app_id')
        ->format(fn($value, $row) => $row->portalApp?->name ?? '-')
        ->searchable(fn(Builder $query, string $term) => $query->orWhereHas(
          'portalApp',
          fn(Builder $query) => $query->where('name', 'like', "%{$term}%")
        )),
      Column::make(__('Subject'), 'subject')
        ->searchable(),
      Column::make(__('Recipients'))
        ->label(function ($row) {
          $html = '<div>' . e(implode(', ', $row->to ?? [])) . '</div>';

          foreach (['CC' => $row->cc, 'BCC' => $row->bcc] as $label => $addresses) {
            if (! empty($addresses)) {
              $html .= '<div class="text-muted small">' . e(__($label)) . ': ' . e(implode(', ', $addresses)) . '</div>';
            }
          }

          return $html;
        })
        ->html(),
      Column::make(__('Status'), 'status')
        ->sortable()
        ->format(fn($value) => ucfirst($value)),
      Column::make(__('Sent At'), 'sent_at')
        ->sortable()
        ->format(fn($value) => $value?->format('Y-m-d H:i') ?? '-'),
      Column::make(__('Created'), 'created_at')
        ->sortable()
        ->format(fn($value) => $value?->format('Y-m-d H:i') ?? '-'),
    ];
  }

  public function builder(): Builder
  {
    return EmailDeliveryLog::query()
      ->with('portalApp')

      // TODO Fix the date filter, it doesn't work
      // ->when($this->getFilter('from_date') !== null, function ($query, $fromDate) {
      //   dd($fromDate);
      //   $query->whereDate('created_at', '>=', $fromDate);
      // })
      // ->when($this->getFilter('to_date') !== null, function ($query, $toDate) {
      //   $query->whereDate('created_at', '<=', $toDate);
      // })
      ->orderByDesc('created_at');
  }

  public function filters(): array
  {
    $portalApps = PortalApp::query()->orderBy('name')->pluck('name', 'id')->toArray();

    return [
      SelectFilter::make(__('Portal App'), 'portal_app')
        ->options(['' => __('All')] + $portalApps)
        ->filter(fn(Builder $query, $value) => $query->where('portal_app_id', $value)),
      SelectFilter::make(__('Status'), 'status')
        ->options([
          '' => __('All'),
          EmailDeliveryLog::STATUS_QUEUED => __('Queued'),
          EmailDeliveryLog::STATUS_SENT => __('Sent'),
          EmailDeliveryLog::STATUS_FAILED => __('Failed'),
        ])
        ->filter(fn(Builder $query, $value) => $query->where('status', $value)),
      // 'from_date' => Filter::make(__('From Date'), [])
      //   ->date(),
      // 'to_date' => Filter::make(__('To Date'), [])
      //   ->date(),
    ];
  }
}
