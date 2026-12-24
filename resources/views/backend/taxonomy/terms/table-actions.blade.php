<div class="d-flex px-0 mt-0 mb-0 justify-content-end">
    <div class="btn-group me-3" role="group" aria-label="View Buttons">
        <!-- Filter Button -->
        @if ($row->children()->count() > 0)
            <a href="?table[filters][taxonomy_term]={{ $row->id }}" class="btn btn-sm btn-primary">
                <i class="fa fa-filter" title="Filter"></i>
            </a>
        @endif

        <!-- History Button -->
        <a href="{{ route('dashboard.taxonomy.terms.history', ['taxonomy' => $row->taxonomy_id, 'term' => $row->id]) }}"
            class="btn btn-sm btn-info">
            <i class="fa fa-clock" title="History"></i>
        </a>
    </div>

    @if ($logged_in_user->hasPermissionTo('user.access.taxonomy.data.editor'))
        <div class="btn-group" role="group" aria-label="Edit Buttons">
            <!-- Edit Button -->
            <a href="{{ route('dashboard.taxonomy.terms.edit', ['taxonomy' => $row->taxonomy_id, 'term' => $row->id]) }}"
                class="btn btn-sm btn-warning">
                <i class="fa fa-pencil" title="Edit"></i>
            </a>

            <!-- Delete Button -->
            <a href="{{ route('dashboard.taxonomy.terms.delete', ['taxonomy' => $row->taxonomy_id, 'term' => $row->id]) }}"
                class="btn btn-sm btn-danger">
                <i class="fa fa-trash" title="Delete"></i>
            </a>
        </div>
    @endif

</div>
