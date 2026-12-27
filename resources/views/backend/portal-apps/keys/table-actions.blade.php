<div>
    {{-- Revoke --}}
    @if (auth()->user()
            ?->hasAnyPermission(['user.access.services.apps']) || auth()->user()?->hasAllAccess())
        @if (!$row->revoked_at)
            <form method="POST" action="{{ route('dashboard.services.apps.keys.revoke', $row) }}">
                @csrf
                <button class="btn btn-sm btn-danger" type="submit">@lang('Revoke')</button>
            </form>
        @else
            <span class="text-muted">@lang('Revoked')</span>
        @endif
    @else
        <span class="text-muted">@lang('No access')</span>
    @endif
</div>
