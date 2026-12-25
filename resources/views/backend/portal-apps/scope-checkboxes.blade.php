{{-- $selected: scopes that start ticked. Flex keeps box and text centred under either Bootstrap version. --}}
<div class="d-flex flex-wrap" style="gap: 1.5rem;">
    @foreach (\App\Domains\Email\Models\PortalApp::SCOPES as $scope => $label)
        <label class="d-inline-flex align-items-center mb-0" for="scope-{{ $scope }}" style="gap: .5rem;">
            <input type="checkbox" class="m-0" name="scopes[]" value="{{ $scope }}" id="scope-{{ $scope }}"
                @if (in_array($scope, $selected, true)) checked @endif>
            <span>{{ __($label) }}</span>
        </label>
    @endforeach
</div>
