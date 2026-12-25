{{-- $section is 'types' or 'items' --}}
<div class="d-flex px-0 mt-0 mb-0">
    <div class="btn-group" role="group" aria-label="">
        <a href="{{ route("dashboard.inventory.{$section}.show", [$kind, $id]) }}" class="btn btn-secondary btn-xs"><i
                class="fa fa-eye" title="View"></i>
        </a>
        @if (auth()->user()->can('user.access.inventory.editor'))
            <a href="{{ route("dashboard.inventory.{$section}.edit", [$kind, $id]) }}" class="btn btn-info btn-xs"><i
                    class="fa fa-pencil" title="Edit"></i>
            </a>
            <a href="{{ route("dashboard.inventory.{$section}.delete", [$kind, $id]) }}"
                class="btn btn-danger btn-xs"><i class="fa fa-trash" title="Delete"></i>
            </a>
        @endif
    </div>
</div>
