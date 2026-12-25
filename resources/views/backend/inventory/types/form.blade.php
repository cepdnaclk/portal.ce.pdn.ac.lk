@extends('backend.layouts.app')

@section('title', __(($type->exists ? 'Edit ' : 'Create ') . $meta['singular'] . ' Type'))

@section('content')
    <div>
        {!! Form::model($type, [
            'url' => $type->exists
                ? route('dashboard.inventory.types.update', [$kind, $type->id])
                : route('dashboard.inventory.types.store', $kind),
            'method' => $type->exists ? 'put' : 'post',
            'class' => 'container',
            'files' => true,
        ]) !!}

        <x-backend.card>
            <x-slot name="header">
                {{ __($meta['singular'] . ' Type') }} :
                {{ $type->exists ? __('Edit') . ' | ' . $type->title : __('Create') }}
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
                    {!! Form::label('subtitle', __('Subtitle'), ['class' => 'col-md-2 col-form-label']) !!}
                    <div class="col-md-10">
                        {!! Form::text('subtitle', null, ['class' => 'form-control', 'maxlength' => 255]) !!}
                        @error('subtitle')
                            <strong>{{ $message }}</strong>
                        @enderror
                    </div>
                </div>

                <div class="form-group row">
                    {!! Form::label('parent_id', __('Parent'), ['class' => 'col-md-2 col-form-label']) !!}
                    <div class="col-md-10">
                        {!! Form::select('parent_id', $parents, null, ['class' => 'form-select', 'placeholder' => __('None')]) !!}
                        @error('parent_id')
                            <strong>{{ $message }}</strong>
                        @enderror
                    </div>
                </div>

                <div class="form-group row">
                    {!! Form::label('description', __('Description'), ['class' => 'col-md-2 col-form-label']) !!}
                    <div class="col-md-10">
                        {!! Form::textarea('description', null, ['class' => 'form-control']) !!}
                        @error('description')
                            <strong>{{ $message }}</strong>
                        @enderror
                    </div>
                </div>

                <div class="form-group row">
                    {!! Form::label('thumb', __('Image'), ['class' => 'col-md-2 col-form-label']) !!}
                    <div class="col-md-10">
                        @if ($type->thumb)
                            <img src="{{ $type->thumbUrl() }}" alt="{{ $type->title }}" class="img-thumbnail d-block mb-2"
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
                {!! Form::submit($type->exists ? __('Update') : __('Create'), [
                    'class' => 'btn btn-primary float-end btn-w-150',
                ]) !!}
            </x-slot>
        </x-backend.card>

        {!! Form::close() !!}
    </div>
@endsection
