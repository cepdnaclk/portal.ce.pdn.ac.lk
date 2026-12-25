<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Inventory\InventoryKind;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Rappasoft\LaravelLivewireTables\Views\Column;

class InventoryTypeTable extends PersistentStateDataTable
{
  public $kind;

  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([25, 50, 100, -1])
      ->setDefaultPerPage(25)
      ->setDefaultSort('id', 'asc');
  }

  public function mount($kind)
  {
    $this->kind = $kind;
  }

  protected function getCookieContextKey(): string
  {
    return (string) $this->kind;
  }

  public function columns(): array
  {
    return [
      Column::make('Code', 'id')
        ->sortable()
        ->format(fn($value, $row) => $row->inventoryCode()),
      Column::make('Title', 'title')
        ->searchable()->sortable(),
      Column::make('Parent')
        ->label(fn($row) => $row->parent?->title),
      Column::make('Description', 'description')
        ->format(fn($value) => Str::limit((string) $value, 100)),
      Column::make('Actions')
        ->label(fn($row) => view('backend.inventory.table-actions', [
          'section' => 'types',
          'kind' => $this->kind,
          'id' => $row->id,
        ])),
    ];
  }

  public function builder(): Builder
  {
    return InventoryKind::get($this->kind)['type']::query()->with('parent');
  }
}
