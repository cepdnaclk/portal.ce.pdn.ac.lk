@extends('frontend.layouts.app')

@section('title', $title)

@section('content')
    {{-- v-pre: titles and fields come from users, so Vue must not compile them --}}
    <div class="container py-4" v-pre>
        @include('frontend.inventory.search-box')

        <div class="d-flex justify-content-between align-items-center">
            <h3 class="mb-0">{{ $title }}</h3>
            @if ($items === null)
                <a class="btn btn-primary" href="{{ route('frontend.inventory.all', $kind) }}">@lang('View All')</a>
            @endif
        </div>

        @if ($categories->isNotEmpty())
            <div class="row g-2 pt-3">
                @foreach ($categories as $category)
                    <div class="col-6 col-sm-3 col-md-2 d-flex">
                        <a class="card text-center text-decoration-none w-100"
                            href="{{ route('frontend.inventory.category', [$kind, $category->id]) }}">
                            <img class="img-fluid p-2 mx-auto" src="{{ $category->thumbUrl() }}"
                                alt="{{ $category->title }}">
                            <div class="p-1">{{ $category->title }}<br>({{ $category->inventoryCode() }})</div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($items !== null)
            @if ($categories->isNotEmpty() && $items->isNotEmpty())
                <hr>
            @endif

            <div class="row g-2 pt-3">
                @foreach ($items as $item)
                    <div class="col-6 col-sm-3 col-md-2 d-flex">
                        <a class="card text-center text-decoration-none w-100"
                            href="{{ route('frontend.inventory.item', [$kind, $item->id]) }}">
                            <img class="img-fluid p-2 mx-auto" src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}">
                            <div class="p-1">{{ $item->title }}<br>({{ $item->inventoryCode() }})</div>
                        </a>
                    </div>
                @endforeach
            </div>

            @if ($categories->isEmpty() && $items->total() === 0)
                <p>@lang('No items listed under this category yet')</p>
            @endif

            <div class="pt-4">
                {{ $items->links('pagination::bootstrap-4') }}
            </div>
        @elseif ($categories->isEmpty())
            <p class="pt-3">@lang('No items listed under this category yet')</p>
        @endif
    </div>
@endsection
