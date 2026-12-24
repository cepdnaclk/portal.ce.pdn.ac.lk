@extends('backend.layouts.app')

@section('title', __($meta['singular'] . ' Types'))

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                {{ __($meta['singular'] . ' Types') }}
            </x-slot>

            <x-slot name="headerActions">
                @if ($logged_in_user->can('user.access.inventory.editor'))
                    <x-utils.link icon="c-icon cil-plus" class="card-header-action" :href="route('dashboard.inventory.types.create', $kind)" :text="__('Create Type')">
                    </x-utils.link>
                @endif
            </x-slot>

            <x-slot name="body">
                @if (session('Success'))
                    <x-utils.alert type="success" dismissable="true">{{ session('Success') }}</x-utils.alert>
                @endif

                <livewire:backend.inventory-type-table :kind="$kind" />
            </x-slot>
        </x-backend.card>
    </div>
@endsection
