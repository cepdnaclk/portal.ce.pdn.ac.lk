@extends('backend.layouts.app')

@section('title', __($location->exists ? 'Edit Location' : 'Create Location'))

@section('content')
    <div>
        {!! Form::model($location, [
            'url' => $location->exists
                ? route('dashboard.inventory.locations.update', $location->id)
                : route('dashboard.inventory.locations.store'),
            'method' => $location->exists ? 'put' : 'post',
            'class' => 'container',
        ]) !!}

        <x-backend.card>
            <x-slot name="header">
                @lang('Location') :
                {{ $location->exists ? __('Edit') . ' | ' . $location->title : __('Create') }}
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
                    {!! Form::label('parent_id', __('Parent'), ['class' => 'col-md-2 col-form-label']) !!}
                    <div class="col-md-10">
                        {!! Form::select('parent_id', $parents, null, ['class' => 'form-select', 'placeholder' => __('None')]) !!}
                        @error('parent_id')
                            <strong>{{ $message }}</strong>
                        @enderror
                    </div>
                </div>
            </x-slot>

            <x-slot name="footer">
                {!! Form::submit($location->exists ? __('Update') : __('Create'), [
                    'class' => 'btn btn-primary float-end btn-w-150',
                ]) !!}
            </x-slot>
        </x-backend.card>

        {!! Form::close() !!}
    </div>
@endsection
