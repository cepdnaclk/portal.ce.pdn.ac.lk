<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Inventory\InventoryKind;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;

class InventoryTypeTable extends PersistentStateDataTable
{
  public array $perPageAccepted = [25, 50, 100];
  public bool $perPageAll = true;

  public string $defaultSortColumn = 'id';
  public string $defaultSortDirection = 'asc';

  public $kind;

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
        ->sortable(),
      Column::make('Title', 'title')
        ->searchable()->sortable(),
      Column::make('Parent'),
      Column::make('Description'),
      Column::make('Actions'),
    ];
  }

  public function query(): Builder
  {
    return InventoryKind::get($this->kind)['type']::query()->with('parent');
  }

  public function rowView(): string
  {
    return 'backend.inventory.types.index-table-row';
  }
}
