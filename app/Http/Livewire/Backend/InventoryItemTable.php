<?php

namespace App\Http\Livewire\Backend;

use App\Domains\Inventory\InventoryKind;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class InventoryItemTable extends PersistentStateDataTable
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
    $hasProductCode = array_key_exists('productCode', InventoryKind::get($this->kind)['item']::fields());

    return array_values(array_filter([
      Column::make('Code', 'id')
        ->sortable()
        ->format(fn($value, $row) => $row->inventoryCode()),
      Column::make('Title', 'title')
        ->searchable()->sortable(),
      $hasProductCode ? Column::make('Product Code')
        ->label(fn($row) => sprintf(
          '%s<div class="small text-muted">%s</div>',
          e($row->productCode),
          e($row->brand)
        ))
        ->html() : null,
      Column::make('Category')
        ->label(fn($row) => $row->type->title),
      Column::make('Quantity', 'quantity')
        ->sortable(),
      Column::make('Actions')
        ->label(fn($row) => view('backend.inventory.table-actions', [
          'section' => 'items',
          'kind' => $this->kind,
          'id' => $row->id,
        ])),
    ]));
  }

  public function builder(): Builder
  {
    return InventoryKind::get($this->kind)['item']::query()->with('type');
  }

  public function filters(): array
  {
    return [
      SelectFilter::make('Category')
        ->options(['' => 'Any'] + InventoryKind::get($this->kind)['type']::fullTitleList())
        ->filter(fn(Builder $query, $value) => $query->where('type_id', $value)),
    ];
  }
}
