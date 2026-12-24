@extends('backend.layouts.app')

@section('title', __('Delete Location'))

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                @lang('Location') : @lang('Delete') | {{ $location->title }}
            </x-slot>

            <x-slot name="body">
                <p>@lang('Are you sure you want to delete')
                    <strong><i>"{{ $location->title }}"</i></strong> ?
                </p>

                @if ($children->isNotEmpty() || $itemsByKind)
                    <div class="alert alert-warning">
                        <strong>@lang('Warning:')</strong>
                        @lang('Deletion is not permitted until the following sub-locations and items are moved or deleted.')
                        <ul>
                            @foreach ($children as $child)
                                <li>
                                    <a href="{{ route('dashboard.inventory.locations.edit', $child->id) }}">{{ $child->title }}</a>
                                </li>
                            @endforeach
                            @foreach ($itemsByKind as $kind => $items)
                                @foreach ($items as $item)
                                    <li>
                                        <a href="{{ route('dashboard.inventory.items.show', [$kind, $item->id]) }}">
                                            {{ $item->inventoryCode() }} - {{ $item->title }}
                                        </a>
                                    </li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @else
                    {!! Form::open([
                        'url' => route('dashboard.inventory.locations.destroy', $location->id),
                        'method' => 'delete',
                    ]) !!}
                    <a href="{{ route('dashboard.inventory.locations.index') }}"
                        class="btn btn-light mr-2">@lang('Back')</a>
                    {!! Form::submit(__('Delete'), ['class' => 'btn btn-danger']) !!}
                    {!! Form::close() !!}
                @endif
            </x-slot>
        </x-backend.card>
    </div>
@endsection
