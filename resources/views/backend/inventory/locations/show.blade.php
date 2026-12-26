@extends('backend.layouts.app')

@section('title', $location->title)

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                @lang('Location') : {{ $location->fullTitle() }}
            </x-slot>

            <x-slot name="headerActions">
                @if ($logged_in_user->can('user.access.inventory.editor'))
                    <x-utils.link icon="c-icon cil-pencil" class="card-header-action" :href="route('dashboard.inventory.locations.edit', $location->id)" :text="__('Edit')">
                    </x-utils.link>
                    <x-utils.link icon="c-icon cil-trash" class="card-header-action" :href="route('dashboard.inventory.locations.delete', $location->id)" :text="__('Delete')">
                    </x-utils.link>
                @endif
            </x-slot>

            <x-slot name="body">
                @if ($location->children->isNotEmpty())
                    <h5>@lang('Sub-locations')</h5>
                    <ul>
                        @foreach ($location->children as $child)
                            <li>
                                <a href="{{ route('dashboard.inventory.locations.show', $child->id) }}">{{ $child->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @forelse ($itemsByKind as $kind => $items)
                    <h5>{{ __(\App\Domains\Inventory\InventoryKind::get($kind)['label']) }}</h5>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>@lang('Code')</th>
                                <th>@lang('Title')</th>
                                <th>@lang('Locations')</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <td>{{ $item->inventoryCode() }}</td>
                                    <td>
                                        <a href="{{ route('dashboard.inventory.items.show', [$kind, $item->id]) }}">{{ $item->title }}</a>
                                    </td>
                                    <td>
                                        @foreach ($item->locations as $itemLocation)
                                            <div>{{ $itemLocation->fullTitle() }}</div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @empty
                    <p>@lang('No items at this location')</p>
                @endforelse
            </x-slot>
        </x-backend.card>
    </div>
@endsection
