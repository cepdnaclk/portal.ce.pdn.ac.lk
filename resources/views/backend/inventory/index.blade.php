@extends('backend.layouts.app')

@section('title', __('Inventory'))

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                @lang('Inventory')
            </x-slot>

            <x-slot name="body">
                <div class="row g-3">
                    @foreach (\App\Domains\Inventory\InventoryKind::KINDS as $kind => $meta)
                        <x-backend.shortcut-card route="{{ route('dashboard.inventory.types.index', $kind) }}"
                            label="{{ __($meta['singular'] . ' Types') }}" />
                        <x-backend.shortcut-card route="{{ route('dashboard.inventory.items.index', $kind) }}"
                            label="{{ __($meta['singular'] . ' Items') }}" />
                    @endforeach
                    <x-backend.shortcut-card route="{{ route('dashboard.inventory.locations.index') }}"
                        label="{{ __('Locations') }}" />
                </div>
            </x-slot>
        </x-backend.card>
    </div>
@endsection
