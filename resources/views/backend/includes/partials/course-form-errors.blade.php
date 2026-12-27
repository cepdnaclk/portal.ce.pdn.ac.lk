{{-- Step 1 shows its messages next to the fields; the other steps have no place for them. --}}
@php($messages = $formStep == 1 ? $errors->get('save') : $errors->all())

@if ($messages)
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach (array_unique($messages) as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
