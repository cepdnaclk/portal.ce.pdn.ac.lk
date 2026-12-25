@if (auth()->user()
        ?->hasAnyPermission(['user.access.services.apps']) || auth()->user()?->hasAllAccess())
    {{-- Revoke/Activate --}}
    @if ($row->status === App\Domains\Email\Models\PortalApp::STATUS_ACTIVE)
        <button class="btn btn-warning btn-sm btn-w-100" type="button"
            wire:click="toggleStatus('{{ $row->id }}')">
            @lang('Revoke')
        </button>
    @else
        <button class="btn btn-success btn-sm btn-w-100" type="button"
            wire:click="toggleStatus('{{ $row->id }}')">
            @lang('Activate')
        </button>
    @endif

    {{-- Keys --}}
    <x-utils.link :href="route('dashboard.services.apps.keys', $row)" class="btn btn-primary btn-sm  btn-w-100" icon="fa fa-key"
        text="{{ __('API Keys') }}" />

    {{-- Delete --}}
    @if (($row->active_keys_count ?? 0) === 0)
        <x-utils.delete-button :href="route('dashboard.services.apps.destroy', $row)" :text="__('')" />
    @endif
@else
    <span class="text-muted">@lang('No access')</span>
@endif
