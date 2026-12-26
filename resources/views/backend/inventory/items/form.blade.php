@extends('backend.layouts.app')

@section('title', __(($item->exists ? 'Edit ' : 'Create ') . $meta['singular'] . ' Item'))

@section('content')
    <div>
        {!! Form::model($item, [
            'url' => $item->exists
                ? route('dashboard.inventory.items.update', [$kind, $item->id])
                : route('dashboard.inventory.items.store', $kind),
            'method' => $item->exists ? 'put' : 'post',
            'class' => 'container',
            'files' => true,
        ]) !!}

        <x-backend.card>
            <x-slot name="header">
                {{ __($meta['singular'] . ' Item') }} :
                {{ $item->exists ? __('Edit') . ' | ' . $item->title : __('Create') }}
            </x-slot>

            <x-slot name="body">
                <div class="form-group row">
                    {!! Form::label('title', __('Title') . '*', ['class' => 'col-md-2 col-form-label']) !!}
                    <div class="col-md-10">
                        {!! Form::text('title', null, ['class' => 'form-control', 'required' => true, 'maxlength' => 191]) !!}
                        @error('title')
                            <strong>{{ $message }}</strong>
                        @enderror
                    </div>
                </div>

                <div class="form-group row">
                    {!! Form::label('type_id', __('Category') . '*', ['class' => 'col-md-2 col-form-label']) !!}
                    <div class="col-md-10">
                        {!! Form::select('type_id', $types, null, [
                            'class' => 'form-select',
                            'placeholder' => __('Select Category'),
                            'required' => true,
                        ]) !!}
                        @error('type_id')
                            <strong>{{ $message }}</strong>
                        @enderror
                    </div>
                </div>

                @foreach ($item::fields() as $name => $field)
                    <div class="form-group row">
                        {!! Form::label($name, __($field['label']), ['class' => 'col-md-2 col-form-label']) !!}
                        <div class="col-md-10">
                            @switch($field['input'])
                                @case('textarea')
                                    {!! Form::textarea($name, null, ['class' => 'form-control', 'rows' => 4]) !!}
                                @break

                                @case('checkbox')
                                    {{-- Plain input: Form::hidden would repeat the old value and undo an unchecked box --}}
                                    <input type="hidden" name="{{ $name }}" value="0">
                                    {!! Form::checkbox($name, 1, null, ['class' => 'form-check-input mt-2', 'id' => $name]) !!}
                                @break

                                @case('number')
                                    {!! Form::number($name, null, ['class' => 'form-control', 'min' => 0, 'step' => $name === 'quantity' ? 1 : 'any']) !!}
                                @break

                                @case('url')
                                    {{-- The browser blocks an imported non-URL value in a url input --}}
                                    @if (validator([$name => $item->$name], [$name => 'nullable|url'])->passes())
                                        {!! Form::url($name, null, ['class' => 'form-control']) !!}
                                    @else
                                        {!! Form::text($name, null, ['class' => 'form-control']) !!}
                                    @endif
                                @break

                                @default
                                    {!! Form::text($name, null, ['class' => 'form-control', 'maxlength' => 191]) !!}
                            @endswitch
                            @error($name)
                                <strong>{{ $message }}</strong>
                            @enderror
                        </div>
                    </div>
                @endforeach

                <fieldset class="form-group row">
                    <legend class="col-md-2 col-form-label">@lang('Locations')</legend>
                    <div class="col-md-10">
                        {{-- Sends an empty value when nothing is ticked. Plain input: Form::hidden would repeat the old value --}}
                        <input type="hidden" name="locations" value="">

                        @php($ticked = (array) old('locations', $item->locations->modelKeys()))
                        <div class="overflow-auto" style="max-height: 15rem;">
                            @forelse ($locations as $id => $path)
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="locations[]"
                                        value="{{ $id }}" id="location-{{ $id }}" {{ in_array($id, $ticked) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="location-{{ $id }}">{{ $path }}</label>
                                </div>
                            @empty
                                <a href="{{ route('dashboard.inventory.locations.create') }}">@lang('No locations yet')</a>
                            @endforelse
                        </div>

                        @error('locations')
                            <strong>{{ $message }}</strong>
                        @enderror
                        @error('locations.*')
                            <strong>{{ $message }}</strong>
                        @enderror
                    </div>
                </fieldset>

                <div class="form-group row">
                    {!! Form::label('thumb', __('Image'), ['class' => 'col-md-2 col-form-label']) !!}
                    <div class="col-md-10">
                        @if ($item->thumb)
                            <img src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}" class="img-thumbnail d-block mb-2"
                                style="max-width: 10rem;">
                        @endif
                        {!! Form::file('thumb', ['class' => 'form-control', 'accept' => '.jpg,.jpeg,.png,.gif']) !!}
                        @error('thumb')
                            <strong>{{ $message }}</strong>
                        @enderror
                    </div>
                </div>
            </x-slot>

            <x-slot name="footer">
                {!! Form::submit($item->exists ? __('Update') : __('Create'), ['class' => 'btn btn-primary float-end btn-w-150']) !!}
            </x-slot>
        </x-backend.card>

        {!! Form::close() !!}
    </div>
@endsection
