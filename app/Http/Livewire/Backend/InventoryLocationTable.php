<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Inventory\Models\InventoryLocation;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;

class InventoryLocationTable extends PersistentStateDataTable
{
  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([25, 50, 100, -1])
      ->setDefaultPerPage(25)
      ->setDefaultSort('id', 'asc');
  }

  public function columns(): array
  {
    return [
      Column::make('ID', 'id')
        ->sortable(),
      Column::make('Location', 'title')
        ->searchable()->sortable()
        ->format(fn($value, $row) => $row->fullTitle()),
      Column::make('Actions')
        ->label(fn($row) => view('backend.inventory.table-actions', [
          'section' => 'locations',
          'params' => [$row->id],
        ])),
    ];
  }

  public function builder(): Builder
  {
    return InventoryLocation::query()->with('parent.parent');
  }
}
