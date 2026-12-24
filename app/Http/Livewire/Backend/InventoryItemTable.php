<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Inventory\InventoryKind;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filter;

class InventoryItemTable extends PersistentStateDataTable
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
    $hasProductCode = array_key_exists('productCode', InventoryKind::get($this->kind)['item']::fields());

    return array_values(array_filter([
      Column::make('Code', 'id')
        ->sortable(),
      Column::make('Title', 'title')
        ->searchable()->sortable(),
      $hasProductCode ? Column::make('Product Code') : null,
      Column::make('Category'),
      Column::make('Quantity', 'quantity')
        ->sortable(),
      Column::make('Actions'),
    ]));
  }

  public function query(): Builder
  {
    return InventoryKind::get($this->kind)['item']::query()
      ->with('type')
      ->when($this->getFilter('category'), fn($query, $typeId) => $query->where('type_id', $typeId));
  }

  public function filters(): array
  {
    return [
      'category' => Filter::make('Category')
        ->select(['' => 'Any'] + InventoryKind::get($this->kind)['type']::fullTitleList()),
    ];
  }

  public function rowView(): string
  {
    return 'backend.inventory.items.index-table-row';
  }
}
