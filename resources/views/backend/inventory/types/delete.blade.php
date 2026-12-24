@extends('backend.layouts.app')

@section('title', __('Delete ' . $meta['singular'] . ' Type'))

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                {{ __($meta['singular'] . ' Type') }} : @lang('Delete') | {{ $type->title }}
            </x-slot>

            <x-slot name="body">
                <p>@lang('Are you sure you want to delete')
                    <strong><i>"{{ $type->title }}"</i></strong> ?
                </p>

                @if ($children->isNotEmpty() || $items->isNotEmpty())
                    <div class="alert alert-warning">
                        <strong>@lang('Warning:')</strong>
                        @lang('Deletion is not permitted until the following child types and items are moved or deleted.')
                        <ul>
                            @foreach ($children as $child)
                                <li>
                                    <a href="{{ route('dashboard.inventory.types.edit', [$kind, $child->id]) }}">
                                        {{ $child->inventoryCode() }} - {{ $child->title }}
                                    </a>
                                </li>
                            @endforeach
                            @foreach ($items as $item)
                                <li>{{ $item->title }}</li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    {!! Form::open([
                        'url' => route('dashboard.inventory.types.destroy', [$kind, $type->id]),
                        'method' => 'delete',
                    ]) !!}
                    <a href="{{ route('dashboard.inventory.types.index', $kind) }}"
                        class="btn btn-light mr-2">@lang('Back')</a>
                    {!! Form::submit(__('Delete'), ['class' => 'btn btn-danger']) !!}
                    {!! Form::close() !!}
                @endif
            </x-slot>
        </x-backend.card>
    </div>
@endsection
