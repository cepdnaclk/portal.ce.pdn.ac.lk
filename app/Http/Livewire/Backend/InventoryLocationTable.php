<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Inventory\Models\InventoryLocation;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;

class InventoryLocationTable extends PersistentStateDataTable
{
  public array $perPageAccepted = [25, 50, 100];
  public bool $perPageAll = true;

  public string $defaultSortColumn = 'id';
  public string $defaultSortDirection = 'asc';

  public function columns(): array
  {
    return [
      Column::make('ID', 'id')
        ->sortable(),
      Column::make('Location', 'title')
        ->searchable()->sortable(),
      Column::make('Actions'),
    ];
  }

  public function query(): Builder
  {
    return InventoryLocation::query()->with('parent.parent');
  }

  public function rowView(): string
  {
    return 'backend.inventory.locations.index-table-row';
  }
}
