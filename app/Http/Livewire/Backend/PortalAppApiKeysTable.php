<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Email\Models\ApiKey;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;

class PortalAppApiKeysTable extends PersistentStateDataTable
{
  public $portalApp;

  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([5, 10, 25, 50, -1])
      ->setDefaultPerPage(10)
      ->setDefaultSort('created_at', 'desc');
  }

  public function mount($portalApp): void
  {
    $this->portalApp = $portalApp;
  }

  protected function getCookieContextKey(): string
  {
    return (string) ($this->portalApp->id ?? 'unknown');
  }

  public function columns(): array
  {
    $date = fn(string $format) => fn($value) => $value?->format($format) ?? '-';

    return [
      Column::make(__('Key Prefix'), 'key_prefix')
        ->searchable()
        ->sortable()
        ->format(fn($value) => '<span class="text-monospace">' . e($value ?? '-') . '</span>')
        ->html(),
      Column::make(__('Created'), 'created_at')
        ->sortable()
        ->format($date('Y-m-d H:i')),
      Column::make(__('Last Used'), 'last_used_at')
        ->sortable()
        ->format($date('Y-m-d H:i')),
      Column::make(__('Expires'), 'expires_at')
        ->sortable()
        ->format($date('Y-m-d')),
      Column::make(__('Revoked'), 'revoked_at')
        ->sortable()
        ->format($date('Y-m-d H:i')),
      Column::make(__('Actions'))
        ->label(fn($row) => view('backend.portal-apps.keys.table-actions', ['row' => $row])),
    ];
  }

  public function builder(): Builder
  {
    return ApiKey::query()
      ->where('portal_app_id', $this->portalApp->id)
      ->orderByDesc('created_at');
  }
}
