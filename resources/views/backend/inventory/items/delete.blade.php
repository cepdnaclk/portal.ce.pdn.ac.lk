@extends('backend.layouts.app')

@section('title', __('Delete ' . $meta['singular'] . ' Item'))

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                {{ __($meta['singular'] . ' Item') }} : @lang('Delete') | {{ $item->title }}
            </x-slot>

            <x-slot name="body">
                <p>@lang('Are you sure you want to delete')
                    <strong><i>"{{ $item->title }}"</i></strong> ({{ $item->inventoryCode() }}) ?
                </p>

                {!! Form::open([
                    'url' => route('dashboard.inventory.items.destroy', [$kind, $item->id]),
                    'method' => 'delete',
                ]) !!}
                <a href="{{ route('dashboard.inventory.items.index', $kind) }}" class="btn btn-light mr-2">@lang('Back')</a>
                {!! Form::submit(__('Delete'), ['class' => 'btn btn-danger']) !!}
                {!! Form::close() !!}
            </x-slot>
        </x-backend.card>
    </div>
@endsection
