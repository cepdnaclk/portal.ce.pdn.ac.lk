<x-livewire-tables::table.cell>
    {{ $row->inventoryCode() }}
</x-livewire-tables::table.cell>

<x-livewire-tables::table.cell>
    {{ $row->title }}
</x-livewire-tables::table.cell>

@if (array_key_exists('productCode', $row::fields()))
    <x-livewire-tables::table.cell>
        {{ $row->productCode }}
        <div class="small text-muted">{{ $row->brand }}</div>
    </x-livewire-tables::table.cell>
@endif

<x-livewire-tables::table.cell>
    {{ $row->type->title }}
</x-livewire-tables::table.cell>

<x-livewire-tables::table.cell>
    {{ $row->quantity }}
</x-livewire-tables::table.cell>

<x-livewire-tables::table.cell>
    <div class="d-flex px-0 mt-0 mb-0">
        <div class="btn-group" role="group" aria-label="">
            <a href="{{ route('dashboard.inventory.items.show', [$this->kind, $row->id]) }}"
                class="btn btn-secondary btn-xs"><i class="fa fa-eye" title="View"></i>
            </a>
            @if (auth()->user()->can('user.access.inventory.editor'))
                <a href="{{ route('dashboard.inventory.items.edit', [$this->kind, $row->id]) }}"
                    class="btn btn-info btn-xs"><i class="fa fa-pencil" title="Edit"></i>
                </a>
                <a href="{{ route('dashboard.inventory.items.delete', [$this->kind, $row->id]) }}"
                    class="btn btn-danger btn-xs"><i class="fa fa-trash" title="Delete"></i>
                </a>
            @endif
        </div>
    </div>
</x-livewire-tables::table.cell>
