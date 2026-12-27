<x-forms.patch :action="route('intranet.user.profile.update')">
    <div class="form-group row">
        <label for="name" class="col-md-3 col-form-label text-md-right">@lang('Name')</label>

        <div class="col-md-9">
            <input type="text" name="name" class="form-control" placeholder="{{ __('Name') }}"
                value="{{ old('name') ?? $logged_in_user->name }}" required autofocus autocomplete="name" />
        </div>
    </div><!--form-group-->

    @if ($logged_in_user->canChangeEmail())
        <div class="form-group row">
            <label for="email" class="col-md-3 col-form-label text-md-right">@lang('E-mail Address')</label>

            <div class="col-md-9">
                <x-utils.alert type="info" class="mb-3" :dismissable="false">
                    <i class="fas fa-info-circle"></i> @lang('If you change your e-mail you will be logged out until you confirm your new e-mail address.')
                </x-utils.alert>

                <input type="email" name="email" id="email" class="form-control"
                    placeholder="{{ __('E-mail Address') }}" value="{{ old('email') ?? $logged_in_user->email }}"
                    required autocomplete="email" />
            </div>
        </div><!--form-group-->
    @endif

    @php
        $timezone = old('timezone', $logged_in_user->timezone);
        // Keep a former name selectable, or saving the form would clear it.
        $timezones = array_unique(array_filter([$logged_in_user->timezone, ...timezone_identifiers_list()]));
    @endphp
    <div class="form-group row">
        <label for="timezone" class="col-md-3 col-form-label text-md-right">@lang('Timezone')</label>

        <div class="col-md-9">
            <select name="timezone" id="timezone" class="form-control">
                <option value="">@lang('Default') ({{ str_replace('_', ' ', config('app.timezone')) }})</option>
                @foreach ($timezones as $name)
                    <option value="{{ $name }}" @selected($name === $timezone)>{{ str_replace('_', ' ', $name) }}</option>
                @endforeach
            </select>
        </div>
    </div><!--form-group-->

    <div class="form-group row mb-0">
        <div class="col col-md-12 float-end">
            <button class="btn btn-sm btn-primary float-end" type="submit">@lang('Update')</button>
        </div>
    </div><!--form-group-->
</x-forms.patch>
