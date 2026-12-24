<x-livewire-tables::table.cell>
    {{ $row->id }}
</x-livewire-tables::table.cell>

<x-livewire-tables::table.cell>
    {{ $row->fullTitle() }}
</x-livewire-tables::table.cell>

<x-livewire-tables::table.cell>
    <div class="d-flex px-0 mt-0 mb-0">
        <div class="btn-group" role="group" aria-label="">
            <a href="{{ route('dashboard.inventory.locations.show', $row->id) }}"
                class="btn btn-secondary btn-xs"><i class="fa fa-eye" title="View"></i>
            </a>
            @if (auth()->user()->can('user.access.inventory.editor'))
                <a href="{{ route('dashboard.inventory.locations.edit', $row->id) }}"
                    class="btn btn-info btn-xs"><i class="fa fa-pencil" title="Edit"></i>
                </a>
                <a href="{{ route('dashboard.inventory.locations.delete', $row->id) }}"
                    class="btn btn-danger btn-xs"><i class="fa fa-trash" title="Delete"></i>
                </a>
            @endif
        </div>
    </div>
</x-livewire-tables::table.cell>
