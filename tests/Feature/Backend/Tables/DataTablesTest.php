<?php

namespace Tests\Feature\Backend\Tables;

use App\Domains\AcademicProgram\Course\Models\Course;
use App\Domains\AcademicProgram\Semester\Models\Semester;
use App\Domains\Announcement\Models\Announcement;
use App\Domains\Auth\Models\Role;
use App\Domains\Auth\Models\User;
use App\Domains\ContentManagement\Models\Article;
use App\Domains\ContentManagement\Models\Event;
use App\Domains\ContentManagement\Models\News;
use App\Domains\Email\Models\ApiKey;
use App\Domains\Email\Models\EmailDeliveryLog;
use App\Domains\Email\Models\PortalApp;
use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use App\Domains\Inventory\Models\InventoryLocation;
use App\Domains\Taxonomy\Models\Taxonomy;
use App\Domains\Taxonomy\Models\TaxonomyFile;
use App\Domains\Taxonomy\Models\TaxonomyList;
use App\Domains\Taxonomy\Models\TaxonomyPage;
use App\Domains\Taxonomy\Models\TaxonomyTerm;
use App\Domains\Tenant\Models\Tenant;
use App\Http\Livewire\Backend as Tables;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Behaviour of all 22 data tables. Each case creates two rows, ALPHA and BRAVO.
 *
 * The table library API is touched only by search(), filter() and sort(), so
 * those are the only methods to change when the library is upgraded.
 */
class DataTablesTest extends TestCase
{
  private const A = 'QQALPHA';

  private const B = 'QQBRAVO';

  private function search($table, string $term)
  {
    return $table->set('search', $term);
  }

  private function filter($table, string $name, $value)
  {
    return $table->set("filterComponents.{$name}", $value);
  }

  private function sort($table, string $field, string $direction)
  {
    return $table->set('sorts', [$field => $direction]);
  }

  /**
   * @dataProvider tables
   * @test
   */
  public function a_table_renders_searches_filters_and_sorts(string $case)
  {
    $this->loginAsAdmin();

    // filter: [name, value matching only ALPHA] or null when the table has none
    // sort: column that orders ALPHA before BRAVO, or null when the query's own
    // orderBy wins over the column sort (existing behaviour)
    $spec = $this->{$case}();
    ['table' => $class, 'params' => $params, 'filter' => $filter, 'sort' => $sort] = $spec;
    [$alpha, $bravo] = $case === 'taxonomyFiles' ? [strtolower(self::A), strtolower(self::B)] : [self::A, self::B];

    // perPage: seeded rows would otherwise push ALPHA/BRAVO off the first page
    $make = fn() => Livewire::test($class, $params)->set('perPage', 50);

    $make()->assertSee($alpha)->assertSee($bravo);

    $this->search($make(), $alpha)->assertSee($alpha)->assertDontSee($bravo);

    if ($filter) {
      $this->filter($make(), ...$filter)->assertSee($alpha)->assertDontSee($bravo);
    }

    foreach ($spec['moreFilters'] ?? [] as [$name, $value]) {
      $this->filter($make(), $name, $value)->assertSee($alpha)->assertDontSee($bravo);
    }

    // Row actions must still point at the right record.
    if (isset($spec['link'])) {
      $make()->assertSeeHtml('href="' . $spec['link'] . '"');
    }

    // Tables that order in the query: BRAVO is newer, so it comes first.
    if ($spec['newestFirst'] ?? false) {
      $make()->assertSeeInOrder([$bravo, $alpha]);
    }

    if ($sort) {
      $this->sort($make(), $sort, 'asc')->assertSeeInOrder([$alpha, $bravo]);
      $this->sort($make(), $sort, 'desc')->assertSeeInOrder([$bravo, $alpha]);
    }
  }

  /** @test */
  public function filters_and_page_size_are_remembered_in_a_cookie()
  {
    $this->loginAsAdmin();
    $this->courses();
    $cookie = 'datatable_state_CourseTable';

    Livewire::test(Tables\CourseTable::class)->set('search', self::A)->set('perPage', 50);

    $saved = app('cookie')->queued($cookie)->getValue();
    $this->assertSame(self::A, json_decode($saved, true)['filters']['search']);
    $this->assertSame(50, json_decode($saved, true)['perPage']);

    app('cookie')->flushQueuedCookies();

    // A later visit to the list page applies the saved search.
    $this->withCookie($cookie, $saved)->get(route('dashboard.courses.index'))
      ->assertSee(self::A)
      ->assertDontSee(self::B);
  }

  /** @test */
  public function the_dashboard_course_link_filters_the_table()
  {
    $this->loginAsAdmin();
    $this->courses();
    $link = route('dashboard.courses.index') . '?table-filters[academic_program]=undergraduate&table-filters[version]=1';

    $this->get(route('dashboard.home'))->assertSee($link);

    $this->get($link)->assertSee(self::A)->assertDontSee(self::B);
  }

  /** @test */
  public function each_table_remembers_its_own_page_size()
  {
    $this->loginAsAdmin();

    Livewire::test(Tables\EventsTable::class)->set('perPage', 5);
    Livewire::test(Tables\AnnouncementTable::class)->set('perPage', 100);

    Livewire::test(Tables\EventsTable::class)->assertSet('perPage', 5);
    Livewire::test(Tables\AnnouncementTable::class)->assertSet('perPage', 100);
  }

  /** @test */
  public function a_page_size_in_the_url_wins_over_the_saved_one()
  {
    $this->loginAsAdmin();
    Livewire::test(Tables\AnnouncementTable::class)->set('perPage', 50);

    Livewire::withQueryParams(['tableperPage' => 100])
      ->test(Tables\AnnouncementTable::class)->assertSet('perPage', 100);

    // A size the table does not offer is ignored.
    Livewire::withQueryParams(['tableperPage' => 7])
      ->test(Tables\AnnouncementTable::class)->assertSet('perPage', 50);
  }

  /**
   * The library shares one page size session key between all tables, so a size
   * another table offers must not undo the user's choice here.
   *
   * @dataProvider tablesOutsideTheBaseClass
   * @test
   */
  public function the_chosen_page_size_is_kept(string $class)
  {
    $this->loginAsAdmin();
    session(['table-perPage' => 20]);

    Livewire::test($class)->set('perPage', 100)->assertSet('perPage', 100);
  }

  /** @test */
  public function a_table_starts_with_its_own_page_size()
  {
    $this->loginAsAdmin();

    Livewire::test(Tables\TaxonomyFileTable::class)->assertSet('perPage', 100);
    Livewire::test(Tables\EventsTable::class)->assertSet('perPage', 10);
    Livewire::test(Tables\CourseTable::class)->assertSet('perPage', 25);
  }

  /**
   * A select with no matching option posts an empty string, which Livewire
   * turns into null for an int property.
   *
   * @dataProvider tablesWithDefaultPageSize
   * @test
   */
  public function an_empty_page_size_falls_back_to_the_default(string $class, int $default)
  {
    $this->loginAsAdmin();

    Livewire::test($class)->set('perPage', '')->assertSet('perPage', $default);
  }

  public static function tablesWithDefaultPageSize(): array
  {
    return [[Tables\SemesterTable::class, 25], [Tables\TaxonomyTable::class, 25]];
  }

  public static function tablesOutsideTheBaseClass(): array
  {
    return [[Tables\AnnouncementTable::class], [Tables\TaxonomyTable::class]];
  }

  /** @test */
  public function the_first_header_click_replaces_the_default_sort()
  {
    $this->loginAsAdmin();
    // The default id order is the reverse of the title order.
    InventoryLocation::factory()->create(['title' => self::B]);
    InventoryLocation::factory()->create(['title' => self::A]);

    Livewire::test(Tables\InventoryLocationTable::class)
      ->set('search', 'QQ')
      ->assertSeeInOrder([self::B, self::A])
      ->call('sortBy', 'title')
      ->assertSet('sorts', ['title' => 'asc'])
      ->assertSeeInOrder([self::A, self::B])
      // Later clicks add to the user's own sort.
      ->call('sortBy', 'id')
      ->assertSet('sorts', ['title' => 'asc', 'id' => 'asc']);

    // The default column itself still flips direction.
    Livewire::test(Tables\InventoryLocationTable::class)
      ->call('sortBy', 'id')
      ->assertSet('sorts', ['id' => 'desc']);

    // A table outside the base class.
    Livewire::test(Tables\TaxonomyTable::class)
      ->call('sortBy', 'name')
      ->assertSet('sorts', ['name' => 'asc']);

    // A table without a default sort.
    Livewire::test(Tables\RolesTable::class)
      ->call('sortBy', 'name')
      ->assertSet('sorts', ['name' => 'asc']);
  }

  /** @test */
  public function search_ignores_surrounding_spaces()
  {
    $this->loginAsAdmin();
    $this->announcements();

    $this->search(Livewire::test(Tables\AnnouncementTable::class), ' ' . self::A . ' ')
      ->assertSee(self::A)
      ->assertDontSee(self::B);
  }

  public static function tables(): array
  {
    return collect([
      'announcements',
      'articles',
      'courses',
      'emailDeliveryLogs',
      'events',
      'inventoryItems',
      'inventoryLocations',
      'inventoryTypes',
      'news',
      'apiKeys',
      'portalApps',
      'roleAssignedUsers',
      'roles',
      'semesters',
      'taxonomyFiles',
      'taxonomyLists',
      'taxonomyPages',
      'taxonomies',
      'taxonomyTerms',
      'tenantAssignedUsers',
      'tenants',
      'users',
    ])->mapWithKeys(fn($case) => [$case => [$case]])->all();
  }

  private function spec(string $class, ?array $filter, ?string $sort, array $params = []): array
  {
    return ['table' => $class, 'params' => $params, 'filter' => $filter, 'sort' => $sort];
  }

  private function age($model, int $days, string $column = 'created_at'): void
  {
    $model->forceFill([$column => now()->subDays($days)])->save();
  }

  private function announcements(): array
  {
    $first = Announcement::factory()->frontend()->create(['message' => self::A, 'type' => 'info', 'starts_at' => now()->subDays(2)]);
    Announcement::factory()->backend()->create(['message' => self::B, 'type' => 'danger', 'starts_at' => now()->subDay()]);

    return $this->spec(Tables\AnnouncementTable::class, ['type', 'info'], 'starts_at') + [
      'moreFilters' => [['area', Announcement::TYPE_FRONTEND]],
      'link' => route('dashboard.announcements.edit', $first),
    ];
  }

  private function articles(): array
  {
    $first = Article::factory()->enabled()->create(['title' => self::A]);
    $second = Article::factory()->disabled()->create(['title' => self::B]);
    $this->age($first, 9, 'published_at');
    $this->age($second, 2, 'published_at');

    return $this->spec(Tables\ArticleTable::class, ['enabled', 1], null) + [
      'newestFirst' => true,
      'link' => route('dashboard.article.edit', $first),
    ];
  }

  private function courses(): array
  {
    [$first, $second] = array_keys(Course::getTypes());
    $course = Course::factory()->create(['name' => self::A, 'type' => $first, 'academic_program' => 'undergraduate', 'version' => 1]);
    Course::factory()->create(['name' => self::B, 'type' => $second, 'academic_program' => 'postgraduate', 'version' => 3]);

    return $this->spec(Tables\CourseTable::class, ['type', $first], 'name') + [
      'moreFilters' => [['academic_program', 'undergraduate'], ['version', 1]],
      'link' => route('dashboard.courses.edit', $course),
    ];
  }

  private function emailDeliveryLogs(): array
  {
    $app = PortalApp::create(['name' => 'Mailer', 'status' => PortalApp::STATUS_ACTIVE]);
    [$key] = ApiKey::issue($app);
    $otherApp = PortalApp::create(['name' => 'Other', 'status' => PortalApp::STATUS_ACTIVE]);
    $days = 9;

    foreach ([self::A => EmailDeliveryLog::STATUS_SENT, self::B => EmailDeliveryLog::STATUS_FAILED] as $subject => $status) {
      $log = EmailDeliveryLog::create([
        'portal_app_id' => $subject === self::A ? $app->id : $otherApp->id,
        'api_key_id' => $key->id,
        'from' => 'from@example.com',
        'to' => ['to@example.com'],
        'subject' => $subject,
        'status' => $status,
      ]);
      $this->age($log, $days);
      $days = 2;
    }

    return $this->spec(Tables\EmailDeliveryLogsTable::class, ['status', EmailDeliveryLog::STATUS_SENT], null) + [
      'moreFilters' => [['portal_app', $app->id]],
      'newestFirst' => true,
    ];
  }

  private function events(): array
  {
    $first = Event::factory()->enabled()->create(['title' => self::A]);
    $second = Event::factory()->disabled()->create(['title' => self::B]);
    $this->age($first, 9, 'created_at');
    $this->age($second, 2, 'created_at');

    return $this->spec(Tables\EventsTable::class, ['enabled', 1], null) + [
      'newestFirst' => true,
      'link' => route('dashboard.event.edit', $first),
    ];
  }

  private function inventoryItems(): array
  {
    $first = ComponentItem::factory()->create(['title' => self::A]);
    ComponentItem::factory()->create(['title' => self::B]);

    return $this->spec(Tables\InventoryItemTable::class, ['category', $first->type_id], 'title', ['kind' => 'components']) + [
      'link' => route('dashboard.inventory.items.edit', ['components', $first->id]),
    ];
  }

  private function inventoryLocations(): array
  {
    $first = InventoryLocation::factory()->create(['title' => self::A]);
    InventoryLocation::factory()->create(['title' => self::B]);

    return $this->spec(Tables\InventoryLocationTable::class, null, 'title') + [
      'link' => route('dashboard.inventory.locations.edit', $first),
    ];
  }

  private function inventoryTypes(): array
  {
    $first = ComponentType::factory()->create(['title' => self::A]);
    ComponentType::factory()->create(['title' => self::B]);

    return $this->spec(Tables\InventoryTypeTable::class, null, 'title', ['kind' => 'components']) + [
      'link' => route('dashboard.inventory.types.edit', ['components', $first->id]),
    ];
  }

  private function news(): array
  {
    $first = News::factory()->enabled()->create(['title' => self::A]);
    $second = News::factory()->disabled()->create(['title' => self::B]);
    $this->age($first, 9, 'published_at');
    $this->age($second, 2, 'published_at');

    return $this->spec(Tables\NewsTable::class, ['enabled', 1], null) + [
      'newestFirst' => true,
      'link' => route('dashboard.news.edit', $first),
    ];
  }

  private function apiKeys(): array
  {
    $app = PortalApp::create(['name' => 'Keys', 'status' => PortalApp::STATUS_ACTIVE]);

    $keys = [];
    foreach ([self::A => 9, self::B => 2] as $prefix => $days) {
      [$key] = ApiKey::issue($app);
      $key->update(['key_prefix' => $prefix]);
      $this->age($key, $days);
      $keys[] = $key;
    }

    return $this->spec(Tables\PortalAppApiKeysTable::class, null, null, ['portalApp' => $app]) + ['newestFirst' => true];
  }

  private function portalApps(): array
  {
    $first = PortalApp::create(['name' => self::A, 'status' => PortalApp::STATUS_ACTIVE]);
    PortalApp::create(['name' => self::B, 'status' => PortalApp::STATUS_REVOKED]);

    return $this->spec(Tables\PortalAppTable::class, ['status', PortalApp::STATUS_ACTIVE], 'name') + [
      'link' => route('dashboard.services.apps.keys', $first),
    ];
  }

  private function twoUsers(): array
  {
    return [
      User::factory()->admin()->create(['name' => self::A]),
      User::factory()->user()->unconfirmed()->create(['name' => self::B]),
    ];
  }

  private function roleAssignedUsers(): array
  {
    $role = Role::where('name', 'Editor')->firstOrFail();
    $users = $this->twoUsers();
    foreach ($users as $user) {
      $user->assignRole($role->name);
    }

    return $this->spec(Tables\RoleAssignedUsersTable::class, ['type', User::TYPE_ADMIN], 'name', ['role' => $role]) + [
      'moreFilters' => [['verified', 'yes']],
      'link' => route('dashboard.auth.user.edit', $users[0]),
    ];
  }

  private function tenantAssignedUsers(): array
  {
    $tenant = Tenant::findOrFail(Tenant::defaultId());
    $users = $this->twoUsers();
    foreach ($users as $user) {
      $this->assignDefaultTenant($user);
    }

    return $this->spec(Tables\TenantAssignedUsersTable::class, ['type', User::TYPE_ADMIN], 'name', ['tenant' => $tenant]) + [
      'moreFilters' => [['verified', 'yes']],
      'link' => route('dashboard.auth.user.edit', $users[0]),
    ];
  }

  private function users(): array
  {
    [$first] = $this->twoUsers();

    return $this->spec(Tables\UsersTable::class, ['type', User::TYPE_ADMIN], 'name') + [
      'moreFilters' => [['verified', 'yes']],
      'link' => route('dashboard.auth.user.edit', $first),
    ];
  }

  private function roles(): array
  {
    $first = Role::factory()->create(['name' => self::A]);
    Role::factory()->create(['name' => self::B]);

    return $this->spec(Tables\RolesTable::class, null, 'name') + ['link' => route('dashboard.auth.role.edit', $first)];
  }

  private function semesters(): array
  {
    // Not version 0: SemesterTable ignores that filter value because 0 is falsy.
    [, $first, $second] = array_keys(Semester::getVersions());
    $semester = Semester::factory()->create(['title' => self::A, 'version' => $first, 'academic_program' => 'undergraduate']);
    Semester::factory()->create(['title' => self::B, 'version' => $second, 'academic_program' => 'postgraduate']);

    return $this->spec(Tables\SemesterTable::class, ['version', $first], 'title') + [
      'moreFilters' => [['academic_program', 'undergraduate']],
      'link' => route('dashboard.semesters.edit', $semester),
    ];
  }

  private function taxonomies(): array
  {
    $first = Taxonomy::factory()->create(['name' => self::A, 'visibility' => true]);
    Taxonomy::factory()->create(['name' => self::B, 'visibility' => false]);

    return $this->spec(Tables\TaxonomyTable::class, ['visibility', 1], 'name') + [
      'link' => route('dashboard.taxonomy.edit', $first),
    ];
  }

  private function taxonomyFiles(): array
  {
    $first = Taxonomy::factory()->create();
    $file = TaxonomyFile::factory()->create(['file_name' => self::A, 'taxonomy_id' => $first->id]);
    TaxonomyFile::factory()->create(['file_name' => self::B, 'taxonomy_id' => Taxonomy::factory()->create()->id]);

    return $this->spec(Tables\TaxonomyFileTable::class, ['taxonomy_id', $first->id], 'file_name') + [
      'link' => route('dashboard.taxonomy-files.edit', $file),
    ];
  }

  private function taxonomyLists(): array
  {
    $taxonomy = Taxonomy::factory()->create();
    $list = TaxonomyList::factory()->create(['name' => self::A, 'taxonomy_id' => $taxonomy->id]);
    TaxonomyList::factory()->fileType()->create(['name' => self::B, 'taxonomy_id' => null]);

    return $this->spec(Tables\TaxonomyListTable::class, ['data_type', 'string'], 'name') + [
      'moreFilters' => [['taxonomy_id', $taxonomy->id]],
      'link' => route('dashboard.taxonomy-lists.edit', $list),
    ];
  }

  private function taxonomyPages(): array
  {
    $first = Taxonomy::factory()->create();
    $page = TaxonomyPage::factory()->create(['slug' => self::A, 'taxonomy_id' => $first->id]);
    TaxonomyPage::factory()->create(['slug' => self::B, 'taxonomy_id' => Taxonomy::factory()->create()->id]);

    return $this->spec(Tables\TaxonomyPageTable::class, ['taxonomy_id', $first->id], 'slug') + [
      'link' => route('dashboard.taxonomy-pages.edit', $page),
    ];
  }

  private function taxonomyTerms(): array
  {
    $taxonomy = Taxonomy::factory()->create();
    // ALPHA/BRAVO go in the code: term names also appear in the filter dropdown.
    $first = TaxonomyTerm::factory()->create(['code' => self::A, 'taxonomy_id' => $taxonomy->id]);
    TaxonomyTerm::factory()->create(['code' => self::B, 'taxonomy_id' => $taxonomy->id]);

    return $this->spec(Tables\TaxonomyTermTable::class, ['taxonomy_term', $first->id], 'code', ['taxonomy' => $taxonomy]) + [
      'link' => route('dashboard.taxonomy.terms.edit', ['taxonomy' => $taxonomy->id, 'term' => $first->id]),
    ];
  }

  private function tenants(): array
  {
    $first = Tenant::factory()->create(['name' => self::A]);
    Tenant::factory()->create(['name' => self::B]);

    return $this->spec(Tables\TenantsTable::class, null, 'name') + ['link' => route('dashboard.tenants.edit', $first)];
  }
}