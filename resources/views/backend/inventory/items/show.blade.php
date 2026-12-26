@extends('backend.layouts.app')

@section('title', $item->title)

@section('content')
    <div>
        <x-backend.card>
            <x-slot name="header">
                {{ __($meta['singular'] . ' Item') }} : {{ $item->title }}
            </x-slot>

            <x-slot name="headerActions">
                @if ($logged_in_user->can('user.access.inventory.editor'))
                    <x-utils.link icon="c-icon cil-pencil" class="card-header-action" :href="route('dashboard.inventory.items.edit', [$kind, $item->id])" :text="__('Edit')">
                    </x-utils.link>
                    <x-utils.link icon="c-icon cil-trash" class="card-header-action" :href="route('dashboard.inventory.items.delete', [$kind, $item->id])" :text="__('Delete')">
                    </x-utils.link>
                @endif
            </x-slot>

            <x-slot name="body">
                <img src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}" class="img-thumbnail mb-3"
                    style="max-width: 12rem;">

                <dl class="row">
                    <dt class="col-md-2">@lang('Code')</dt>
                    <dd class="col-md-10">{{ $item->inventoryCode() }}</dd>

                    <dt class="col-md-2">@lang('Title')</dt>
                    <dd class="col-md-10">{{ $item->title }}</dd>

                    <dt class="col-md-2">@lang('Category')</dt>
                    <dd class="col-md-10">
                        <a href="{{ route('dashboard.inventory.types.show', [$kind, $item->type_id]) }}">
                            {{ $item->type->fullTitle() }}
                        </a>
                    </dd>

                    <dt class="col-md-2">@lang('Locations')</dt>
                    <dd class="col-md-10">
                        @forelse (collect(\App\Domains\Inventory\Models\InventoryLocation::fullTitleList())->only($item->locations->modelKeys())->sort() as $id => $path)
                            <div><a href="{{ route('dashboard.inventory.locations.show', $id) }}">{{ $path }}</a></div>
                        @empty
                            @lang('N/A')
                        @endforelse
                    </dd>

                    @foreach ($item::fields() as $name => $field)
                        @php($value = $item->$name)
                        <dt class="col-md-2">{{ __($field['label']) }}</dt>
                        <dd class="col-md-10">
                            @if ($field['input'] === 'checkbox')
                                {{ $value ? __('Yes') : __('No') }}
                            @elseif ($value === null || $value === '')
                                @lang('N/A')
                            @elseif ($field['input'] === 'textarea')
                                {!! nl2br(e($value)) !!}
                            @elseif ($field['input'] === 'url' && preg_match('#^https?://#i', $value))
                                {{-- Imported values were never validated, so only http(s) becomes a link --}}
                                <a href="{{ $value }}" target="_blank" rel="noopener noreferrer">{{ $value }}</a>
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    @endforeach
                </dl>
            </x-slot>
        </x-backend.card>
    </div>
@endsection
