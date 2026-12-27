@if ($canEdit)
    @if ($row->enabled)
        <i class="fas fa-toggle-on fa-2x" style="color: #0ca678; cursor: pointer;"
            wire:click="toggleEnable({{ $row->id }})"></i>
    @else
        <i class="fas fa-toggle-on fa-2x fa-rotate-180" style="color: #3c4b64; cursor: pointer;"
            wire:click="toggleEnable({{ $row->id }})"></i>
    @endif
@else
    <i class="fas fa-toggle-on fa-2x fa-rotate-180" style="color: #3c4b64; opacity: 0.6;"></i>
@endif
