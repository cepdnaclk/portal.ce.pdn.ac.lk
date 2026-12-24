@extends('frontend.layouts.app')

@section('title', __('Intranet'))

@section('content')
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <x-frontend.card>
                    <x-slot name="header">
                        @lang('Intranet')
                    </x-slot>

                    <x-slot name="body">
                        @lang('You are logged in!')
                    </x-slot>
                </x-frontend.card>

                <h4 class="pt-4">@lang('Department Inventory')</h4>
                @include('frontend.inventory.search-box')
                <div class="row g-3">
                    @foreach (\App\Domains\Inventory\InventoryKind::KINDS as $kind => $meta)
                        <div class="col-12 col-md-4">
                            <a class="card text-center text-decoration-none p-4 h-100"
                                href="{{ route('frontend.inventory.kind', $kind) }}">
                                <h5 class="mb-0">{{ __($meta['label']) }}</h5>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div><!--col-md-10-->
        </div><!--row-->
    </div><!--container-->
@endsection
