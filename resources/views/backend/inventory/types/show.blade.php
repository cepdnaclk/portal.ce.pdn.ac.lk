@extends('backend.layouts.app')

@section('title', $type->title)

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                {{ __($meta['singular'] . ' Type') }} : {{ $type->title }}
            </x-slot>

            <x-slot name="headerActions">
                @if ($logged_in_user->can('user.access.inventory.editor'))
                    <x-utils.link icon="c-icon cil-pencil" class="card-header-action" :href="route('dashboard.inventory.types.edit', [$kind, $type->id])" :text="__('Edit')">
                    </x-utils.link>
                    <x-utils.link icon="c-icon cil-trash" class="card-header-action" :href="route('dashboard.inventory.types.delete', [$kind, $type->id])" :text="__('Delete')">
                    </x-utils.link>
                @endif
            </x-slot>

            <x-slot name="body">
                <img src="{{ $type->thumbUrl() }}" alt="{{ $type->title }}" class="img-thumbnail mb-3"
                    style="max-width: 12rem;">

                <dl class="row">
                    <dt class="col-md-2">@lang('Code')</dt>
                    <dd class="col-md-10">{{ $type->inventoryCode() }}</dd>

                    <dt class="col-md-2">@lang('Title')</dt>
                    <dd class="col-md-10">{{ $type->title }}</dd>

                    <dt class="col-md-2">@lang('Subtitle')</dt>
                    <dd class="col-md-10">{{ $type->subtitle ?? __('N/A') }}</dd>

                    <dt class="col-md-2">@lang('Parent')</dt>
                    <dd class="col-md-10">
                        @if ($type->parent)
                            <a href="{{ route('dashboard.inventory.types.show', [$kind, $type->parent->id]) }}">
                                {{ $type->parent->fullTitle() }}
                            </a>
                        @else
                            @lang('N/A')
                        @endif
                    </dd>

                    <dt class="col-md-2">@lang('Description')</dt>
                    <dd class="col-md-10">{!! nl2br(e($type->description ?? __('N/A'))) !!}</dd>
                </dl>
            </x-slot>
        </x-backend.card>
    </div>
@endsection
