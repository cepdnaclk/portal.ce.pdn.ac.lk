<div class="c-sidebar c-sidebar-dark c-sidebar-fixed c-sidebar-lg-show" id="sidebar">

    <ul class="c-sidebar-nav">
        <li class="c-sidebar-nav-item">
            <x-utils.link class="c-sidebar-nav-link" :href="route('dashboard.home')" :active="activeClass(Route::is('dashboard.home'), 'c-active')"
                icon="c-sidebar-nav-icon fa fa-tachometer" :text="__('Dashboard')" />
        </li>

        {{-- Access Control --}}
        @if (
            $logged_in_user->hasAllAccess() ||
                ($logged_in_user->can('admin.access.user.list') ||
                    $logged_in_user->can('admin.access.user.deactivate') ||
                    $logged_in_user->can('admin.access.user.reactivate') ||
                    $logged_in_user->can('admin.access.user.clear-session') ||
                    $logged_in_user->can('admin.access.user.impersonate') ||
                    $logged_in_user->can('admin.access.user.change-password')))
            <li class="c-sidebar-nav-title">@lang('System')</li>

            <li
                class="c-sidebar-nav-dropdown {{ activeClass(Route::is('dashboard.auth.user.*') || Route::is('dashboard.auth.role.*') || Route::is('dashboard.tenants.*'), 'c-open c-show') }}">
                <x-utils.link href="#" icon="c-sidebar-nav-icon fa fa-user" class="c-sidebar-nav-dropdown-toggle"
                    :text="__('Access')" />

                <ul class="c-sidebar-nav-dropdown-items">
                    @if (
                        $logged_in_user->hasAllAccess() ||
                            ($logged_in_user->can('admin.access.user.list') ||
                                $logged_in_user->can('admin.access.user.deactivate') ||
                                $logged_in_user->can('admin.access.user.reactivate') ||
                                $logged_in_user->can('admin.access.user.clear-session') ||
                                $logged_in_user->can('admin.access.user.impersonate') ||
                                $logged_in_user->can('admin.access.user.change-password')))
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.auth.user.index')" class="c-sidebar-nav-link" :text="__('User Management')"
                                :active="activeClass(Route::is('dashboard.auth.user.*'), 'c-active')" />
                        </li>
                    @endif

                    @if ($logged_in_user->hasAllAccess())
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.auth.role.index')" class="c-sidebar-nav-link" :text="__('Role Management')"
                                :active="activeClass(Route::is('dashboard.auth.role.*'), 'c-active')" />
                        </li>
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.tenants.index')" class="c-sidebar-nav-link" :text="__('Tenant Management')"
                                :active="activeClass(Route::is('dashboard.tenants.*'), 'c-active')" />
                        </li>
                    @endif
                </ul>
            </li>
        @endif

        {{-- Logs --}}
        @if ($logged_in_user->hasAllAccess())
            <li class="c-sidebar-nav-dropdown">
                <x-utils.link href="#" icon="c-sidebar-nav-icon fa fa-list" class="c-sidebar-nav-dropdown-toggle"
                    :text="__('Logs')" />

                <ul class="c-sidebar-nav-dropdown-items">
                    <li class="c-sidebar-nav-item">
                        <x-utils.link :href="route('log-viewer::dashboard')" class="c-sidebar-nav-link" :text="__('Dashboard')" />
                    </li>
                    <li class="c-sidebar-nav-item">
                        <x-utils.link :href="route('log-viewer::logs.list')" class="c-sidebar-nav-link" :text="__('Log Records')" />
                    </li>
                </ul>
            </li>
        @endif


        <li class="c-sidebar-nav-title">@lang('Tools')</li>

        {{-- Content Management --}}
        @if (
            $logged_in_user->hasAnyPermission([
                'user.access.editor.articles',
                'user.access.editor.news',
                'user.access.editor.events',
                'user.access.editor.announcements',
            ]))
            <li
                class="c-sidebar-nav-dropdown {{ activeClass(Route::is('dashboard.article.*') || Route::is('dashboard.news.*') || Route::is('dashboard.event.*'), 'c-open c-show') }}">
                <x-utils.link href="#" icon="c-sidebar-nav-icon fa fa-newspaper-o"
                    class="c-sidebar-nav-dropdown-toggle" :text="__('Content Management')"></x-utils.link>

                <ul class="c-sidebar-nav-dropdown-items">
                    @if ($logged_in_user->hasPermissionTo('user.access.editor.announcements'))
                        {{-- Announcements --}}
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.announcements.index')" class="c-sidebar-nav-link" :text="__('Announcements')"
                                :active="activeClass(Route::is('dashboard.announcements.*'), 'c-active')"></x-utils.link>
                        </li>
                    @endif

                    @if ($logged_in_user->hasPermissionTo('user.access.editor.articles'))
                        {{-- Articles --}}
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.article.index')" class="c-sidebar-nav-link" :text="__('Articles')"
                                :active="activeClass(Route::is('dashboard.article.*'), 'c-active')"></x-utils.link>
                        </li>
                    @endif

                    @if ($logged_in_user->hasPermissionTo('user.access.editor.news'))
                        {{-- News --}}
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.news.index')" class="c-sidebar-nav-link" :text="__('News')"
                                :active="activeClass(Route::is('dashboard.news.*'), 'c-active')"></x-utils.link>
                        </li>
                    @endif
                    @if ($logged_in_user->hasPermissionTo('user.access.editor.events'))
                        {{-- Events --}}
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.event.index')" class="c-sidebar-nav-link" :text="__('Events')"
                                :active="activeClass(Route::is('dashboard.event.*'), 'c-active')"></x-utils.link>
                        </li>
                    @endif
                </ul>
            </li>
        @endif

        {{-- Academic Program --}}
        @if ($logged_in_user->hasAnyPermission(['user.access.academic.semester', 'user.access.academic.course']))
            <li
                class="c-sidebar-nav-dropdown {{ activeClass(Route::is('dashboard.semesters.*') || Route::is('dashboard.courses.*'), 'c-open c-show') }}">
                <x-utils.link href="#" icon="c-sidebar-nav-icon fa fa-book" class="c-sidebar-nav-dropdown-toggle"
                    :text="__('Academic Program')"></x-utils.link>

                <ul class="c-sidebar-nav-dropdown-items">
                    {{-- Semesters --}}
                    <li class="c-sidebar-nav-item">
                        <x-utils.link :href="route('dashboard.semesters.index')" class="c-sidebar-nav-link" :text="__('Semesters')"
                            :active="activeClass(Route::is('dashboard.semesters.*'), 'c-active')"></x-utils.link>
                    </li>
                    {{-- Courses --}}
                    <li class="c-sidebar-nav-item">
                        <x-utils.link :href="route('dashboard.courses.index')" class="c-sidebar-nav-link" :text="__('Courses')"
                            :active="activeClass(Route::is('dashboard.courses.*'), 'c-active')"></x-utils.link>
                    </li>
                </ul>
            </li>
        @endif

        {{-- Taxonomies --}}
        @if (
            $logged_in_user->hasAnyPermission([
                'user.access.taxonomy.data.editor',
                'user.access.taxonomy.data.viewer',
                'user.access.taxonomy.file.editor',
                'user.access.taxonomy.file.viewer',
                'user.access.taxonomy.page.editor',
                'user.access.taxonomy.page.viewer',
                'user.access.taxonomy.list.editor',
                'user.access.taxonomy.list.viewer',
            ]))
            <li
                class="c-sidebar-nav-dropdown {{ activeClass(Route::is('dashboard.taxonomy.*') || Route::is('dashboard.taxonomy-files.*') || Route::is('dashboard.taxonomy-pages.*') || Route::is('dashboard.taxonomy-lists.*'), 'c-open c-show') }}">
                <x-utils.link href="#" icon="c-sidebar-nav-icon fa fa-sitemap"
                    class="c-sidebar-nav-dropdown-toggle" :text="__('Taxonomies')"></x-utils.link>

                <ul class="c-sidebar-nav-dropdown-items">
                    {{-- Taxonomy Data --}}
                    @if ($logged_in_user->hasAnyPermission(['user.access.taxonomy.data.editor', 'user.access.taxonomy.data.viewer']))
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.taxonomy.index')" class="c-sidebar-nav-link" :text="__('Data')"
                                :active="activeClass(Route::is('dashboard.taxonomy.data.*'), 'c-active')"></x-utils.link>
                        </li>
                    @endif

                    {{-- Taxonomy File --}}
                    @if ($logged_in_user->hasAnyPermission(['user.access.taxonomy.file.editor', 'user.access.taxonomy.file.viewer']))
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.taxonomy-files.index')" class="c-sidebar-nav-link" :text="__('Files')"
                                :active="activeClass(Route::is('dashboard.taxonomy-files.*'), 'c-active')"></x-utils.link>
                        </li>
                    @endif

                    {{-- Taxonomy List --}}
                    @if ($logged_in_user->hasAnyPermission(['user.access.taxonomy.list.editor', 'user.access.taxonomy.list.viewer']))
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.taxonomy-lists.index')" class="c-sidebar-nav-link" :text="__('Lists')"
                                :active="activeClass(Route::is('dashboard.taxonomy-lists.*'), 'c-active')"></x-utils.link>
                        </li>
                    @endif

                    {{-- Taxonomy Page --}}
                    @if ($logged_in_user->hasAnyPermission(['user.access.taxonomy.page.editor', 'user.access.taxonomy.page.viewer']))
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.taxonomy-pages.index')" class="c-sidebar-nav-link" :text="__('Pages')"
                                :active="activeClass(Route::is('dashboard.taxonomy-pages.*'), 'c-active')"></x-utils.link>
                        </li>
                    @endif
                </ul>
            </li>
        @endif

        {{-- Inventory --}}
        @canany(['user.access.inventory.editor', 'user.access.inventory.viewer'])
            <li class="c-sidebar-nav-dropdown {{ activeClass(Route::is('dashboard.inventory.*'), 'c-open c-show') }}">
                <x-utils.link href="#" icon="c-sidebar-nav-icon fa fa-archive" class="c-sidebar-nav-dropdown-toggle"
                    :text="__('Inventory')"></x-utils.link>

                <ul class="c-sidebar-nav-dropdown-items">
                    @foreach (\App\Domains\Inventory\InventoryKind::KINDS as $kind => $meta)
                        <li class="c-sidebar-nav-item">
                            <x-utils.link :href="route('dashboard.inventory.items.index', $kind)" class="c-sidebar-nav-link" :text="__($meta['label'])"
                                :active="activeClass(
                                    request()->is('dashboard/inventory/' . $kind . '/*'),
                                    'c-active',
                                )"></x-utils.link>
                        </li>
                    @endforeach
                    <li class="c-sidebar-nav-item">
                        <x-utils.link :href="route('dashboard.inventory.locations.index')" class="c-sidebar-nav-link" :text="__('Locations')"
                            :active="activeClass(Route::is('dashboard.inventory.locations.*'), 'c-active')"></x-utils.link>
                    </li>
                </ul>
            </li>
        @endcanany

        {{-- Services --}}
        <li class="c-sidebar-nav-title">@lang('Services')</li>
        @if (
            $logged_in_user->hasAnyPermission(['user.access.services.apps', 'user.access.services.email']) ||
                $logged_in_user->hasAllAccess())
            {{-- Apps --}}
            @if ($logged_in_user->hasAnyPermission(['user.access.services.apps']) || $logged_in_user->hasAllAccess())
                <li
                    class="c-sidebar-nav-dropdown {{ activeClass(Route::is('dashboard.services.apps.*'), 'c-open c-show') }}">
                    <x-utils.link href="#" icon="c-sidebar-nav-icon fa fa-rocket"
                        class="c-sidebar-nav-dropdown-toggle" :text="__('Apps')"></x-utils.link>

                    <ul class="c-sidebar-nav-dropdown-items">
                        {{-- App Management  --}}
                        <x-utils.link :href="route('dashboard.services.apps')" class="c-sidebar-nav-link" :text="__('App Management')"
                            :active="activeClass(Route::is('dashboard.services.apps'), 'c-active')" />
                    </ul>
                </li>
            @endif

            {{-- Email Service --}}
            @if ($logged_in_user->hasAnyPermission(['user.access.services.email']) || $logged_in_user->hasAllAccess())
                <li
                    class="c-sidebar-nav-dropdown {{ activeClass(Route::is('dashboard.services.email.*'), 'c-open c-show') }}">
                    <x-utils.link href="#" icon="c-sidebar-nav-icon fa fa-envelope"
                        class="c-sidebar-nav-dropdown-toggle" :text="__('Email Service')"></x-utils.link>

                    <ul class="c-sidebar-nav-dropdown-items">
                        {{-- Email History  --}}
                        <x-utils.link :href="route('dashboard.services.email.history')" class="c-sidebar-nav-link" :text="__('Email History')"
                            :active="activeClass(Route::is('dashboard.services.email.history'), 'c-active')" />
                    </ul>
                </li>
            @endif
        @endif
    </ul>

    <button class="c-sidebar-minimizer c-class-toggler" type="button" data-target="_parent"
        data-class="c-sidebar-minimized"></button>
</div><!--sidebar-->
