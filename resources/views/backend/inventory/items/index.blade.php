@extends('backend.layouts.app')

@section('title', __($meta['singular'] . ' Items'))

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                {{ __($meta['singular'] . ' Items') }}
            </x-slot>

            <x-slot name="headerActions">
                <x-utils.link icon="c-icon cil-list" class="card-header-action" :href="route('dashboard.inventory.types.index', $kind)" :text="__('Types')">
                </x-utils.link>
                @if ($logged_in_user->can('user.access.inventory.editor'))
                    <x-utils.link icon="c-icon cil-plus" class="card-header-action" :href="route('dashboard.inventory.items.create', $kind)" :text="__('Create Item')">
                    </x-utils.link>
                @endif
            </x-slot>

            <x-slot name="body">
                @if (session('Success'))
                    <x-utils.alert type="success" dismissable="true">{{ session('Success') }}</x-utils.alert>
                @endif

                <livewire:backend.inventory-item-table :kind="$kind" />
            </x-slot>
        </x-backend.card>
    </div>
@endsection
