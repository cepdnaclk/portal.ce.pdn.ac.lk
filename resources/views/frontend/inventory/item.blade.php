@extends('frontend.layouts.app')

@section('title', $item->title)

@section('content')
    {{-- v-pre: titles and fields come from users, so Vue must not compile them --}}
    <div class="container py-4" v-pre>
        <div class="row">
            <div class="col-12 col-md-4 mb-4">
                <img class="img-fluid img-thumbnail p-3" src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}">
            </div>

            <div class="col-12 col-md-8 mb-4">
                <div class="d-flex justify-content-between align-items-start">
                    <h3>
                        {{ $item->title }}<br>
                        <small class="text-muted">{{ $item->inventoryCode() }}</small>
                    </h3>

                    @if (Route::has('dashboard.inventory.items.edit') &&
                            auth()->check() &&
                            auth()->user()->can('user.access.inventory.editor'))
                        <a class="btn btn-info btn-sm" title="@lang('Edit')" aria-label="@lang('Edit')"
                            href="{{ route('dashboard.inventory.items.edit', [$kind, $item->id]) }}">
                            @lang('Edit')
                        </a>
                    @endif
                </div>

                <hr>

                <dl class="row">
                    <dt class="col-sm-3">@lang('Category')</dt>
                    <dd class="col-sm-9">
                        @foreach ($path as $type)
                            <a href="{{ route('frontend.inventory.category', [$kind, $type->id]) }}">{{ $type->title }}</a>
                            @if (!$loop->last)
                                &gt;
                            @endif
                        @endforeach
                    </dd>

                    @if ($item->locations->isNotEmpty())
                        <dt class="col-sm-3">@lang('Locations')</dt>
                        <dd class="col-sm-9">
                            @foreach (collect(\App\Domains\Inventory\Models\InventoryLocation::fullTitleList())->only($item->locations->modelKeys())->sort() as $path)
                                <div>{{ $path }}</div>
                            @endforeach
                        </dd>
                    @endif

                    {{-- The price is not public --}}
                    @foreach (\Illuminate\Support\Arr::except($item::fields(), 'price') as $name => $field)
                        @php($value = $item->$name)
                        @continue($value === null || $value === '' || $value === false)

                        <dt class="col-sm-3">{{ __($field['label']) }}</dt>
                        <dd class="col-sm-9">
                            @if ($field['input'] === 'checkbox')
                                @lang('Yes')
                            @elseif ($field['input'] === 'textarea')
                                {!! nl2br(e($value)) !!}
                            @elseif ($field['input'] === 'url' && preg_match('#^https?://#i', $value))
                                <a href="{{ $value }}" target="_blank"
                                    rel="noopener noreferrer">{{ $value }}</a>
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                    @endforeach
                </dl>
            </div>
        </div>
    </div>
@endsection
