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
                        {!! Form::text('title', null, ['class' => 'form-control', 'required' => true, 'maxlength' => 255]) !!}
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
                                    {!! Form::url($name, null, ['class' => 'form-control']) !!}
                                @break

                                @default
                                    {!! Form::text($name, null, ['class' => 'form-control', 'maxlength' => 255]) !!}
                            @endswitch
                            @error($name)
                                <strong>{{ $message }}</strong>
                            @enderror
                        </div>
                    </div>
                @endforeach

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
