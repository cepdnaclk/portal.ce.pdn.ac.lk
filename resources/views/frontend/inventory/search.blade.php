@extends('frontend.layouts.app')

@section('title', __('Search'))

@section('content')
    {{-- v-pre: the search text and titles come from users, so Vue must not compile them --}}
    <div class="container py-4" v-pre>
        @include('frontend.inventory.search-box')

        @if ($kind !== null)
            <p><a href="{{ route('frontend.inventory.search', ['keywords' => $keywords]) }}">@lang('All kinds')</a></p>
        @endif

        @foreach ($results as $name => $items)
            <div class="d-flex justify-content-between align-items-center pt-3">
                <h4 class="mb-0">
                    {{ __(\App\Domains\Inventory\InventoryKind::get($name)['label']) }} ({{ $items->total() }})
                </h4>
                @if ($kind === null && $items->hasMorePages())
                    <a href="{{ route('frontend.inventory.search', ['keywords' => $keywords, 'kind' => $name]) }}">
                        @lang('View all')
                    </a>
                @endif
            </div>

            <div class="row g-2 pt-3">
                @foreach ($items as $item)
                    <div class="col-6 col-sm-3 col-md-2 d-flex">
                        <a class="card text-center text-decoration-none w-100"
                            href="{{ route('frontend.inventory.item', [$name, $item->id]) }}">
                            <img class="img-fluid p-2 mx-auto" src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}">
                            <div class="p-1">{{ $item->title }}<br>({{ $item->inventoryCode() }})</div>
                        </a>
                    </div>
                @endforeach
            </div>

            @if ($kind !== null)
                <div class="pt-4">
                    {{ $items->links('pagination::bootstrap-4') }}
                </div>
            @endif
        @endforeach

        @if ($keywords !== '' && !$results)
            <p class="pt-3">@lang('No search results. Please try again with different keywords.')</p>
        @endif
    </div>
@endsection
