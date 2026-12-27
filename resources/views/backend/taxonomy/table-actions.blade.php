<div class="d-flex px-0 mt-0 mb-0">
    <div class="btn-group me-3" role="group" aria-label="View Buttons">
        <!-- History Button -->
        <a href="{{ route('dashboard.taxonomy.history', $row) }}" class="btn btn-sm btn-info">
            <i class="fa fa-clock" title="History"></i>
        </a>

        <!-- View Button -->
        <a href="{{ route('dashboard.taxonomy.view', $row) }}" class="btn btn-sm btn-primary">
            <i class="fa fa-eye" title="View"></i>
        </a>
    </div>

    <div class="btn-group" role="group" aria-label="Edit Buttons">
        <!-- Manage Button -->
        <a href="{{ route('dashboard.taxonomy.terms.index', $row) }}" class="btn btn-sm btn-secondary">
            <i class="fa fa-list" title="Manage"></i>
        </a>

        @if ($logged_in_user->hasPermissionTo('user.access.taxonomy.data.editor'))
            <!-- Edit Button -->
            <a href="{{ route('dashboard.taxonomy.edit', $row) }}" class="btn btn-sm btn-warning">
                <i class="fa fa-pencil" title="Edit"></i>
            </a>

            <!-- Delete Button -->
            <a href="{{ route('dashboard.taxonomy.delete', $row) }}" class="btn btn-sm btn-danger">
                <i class="fa fa-trash" title="Delete"></i>
            </a>
        @endif



    </div>
</div>
