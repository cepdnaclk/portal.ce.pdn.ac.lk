@extends('backend.layouts.app')

@section('title', __('Locations'))

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                @lang('Locations')
            </x-slot>

            <x-slot name="headerActions">
                @if ($logged_in_user->can('user.access.inventory.editor'))
                    <x-utils.link icon="c-icon cil-plus" class="card-header-action" :href="route('dashboard.inventory.locations.create')" :text="__('Create Location')">
                    </x-utils.link>
                @endif
            </x-slot>

            <x-slot name="body">
                @if (session('Success'))
                    <x-utils.alert type="success" dismissable="true">{{ session('Success') }}</x-utils.alert>
                @endif

                <livewire:backend.inventory-location-table />
            </x-slot>
        </x-backend.card>
    </div>
@endsection
