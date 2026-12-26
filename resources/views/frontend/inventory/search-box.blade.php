<form method="GET" action="{{ route('frontend.inventory.search') }}" class="mb-3" role="search">
    <label class="sr-only visually-hidden" for="inventory-keywords">@lang('Search the inventory')</label>
    <div class="d-flex">
        <input type="search" class="form-control" id="inventory-keywords" name="keywords" maxlength="255"
            value="{{ $keywords ?? '' }}" placeholder="@lang('Search the inventory')">
        <button type="submit" class="btn btn-primary ml-2 ms-2">@lang('Search')</button>
    </div>
</form>
