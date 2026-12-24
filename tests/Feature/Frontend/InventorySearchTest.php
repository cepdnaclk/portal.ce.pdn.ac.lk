<?php

namespace Tests\Feature\Frontend;

use App\Domains\Auth\Models\User;
use App\Domains\Inventory\InventoryKind;
use App\Domains\Inventory\Models\ComponentItem;
use App\Domains\Inventory\Models\ComponentType;
use Tests\TestCase;

class InventorySearchTest extends TestCase
{
  public function test_vue_does_not_compile_the_search_text()
  {
    $payload = '{{ 7*7 }}';
    $dom = new \DOMDocument();
    @$dom->loadHTML($this->get('/inventory/search?keywords=' . urlencode($payload))->assertOk()->getContent());
    $xpath = new \DOMXPath($dom);
    $inApp = "//div[@id='app']//*[text()[contains(., '{$payload}')] or @*[contains(., '{$payload}')]]";

    $this->assertGreaterThan(0, $xpath->query($inApp)->length);
    $this->assertSame(0, $xpath->query("{$inApp}[not(ancestor-or-self::*[@v-pre])]")->length);
  }

  /** @dataProvider emptySearches */
  public function test_an_empty_or_odd_search_shows_only_the_box(string $query)
  {
    ComponentItem::factory()->create(['title' => 'Arduino Uno']);

    $this->get("/inventory/search{$query}")->assertOk()->assertDontSee('Arduino Uno');
  }

  public function emptySearches(): array
  {
    return [[''], ['?keywords='], ['?keywords=%20'], ['?keywords[]=a'], ['?keywords=%25']];
  }

  public function test_a_guest_finds_items_of_every_kind()
  {
    foreach (InventoryKind::KINDS as $kind => $meta) {
      $items[$kind] = $meta['item']::factory()->create(['title' => "Widget {$kind}"]);
    }

    $page = $this->get('/inventory/search?keywords=widget')->assertOk();

    foreach ($items as $kind => $item) {
      $page->assertSee("Widget {$kind}")->assertSee(route('frontend.inventory.item', [$kind, $item->id]));
    }

    $this->get('/inventory/search?keywords=nothing-here')->assertOk()
      ->assertSee('No search results. Please try again with different keywords.');
  }

  public function test_many_matches_are_cut_and_paged_by_kind()
  {
    $type = ComponentType::factory()->create();
    ComponentItem::factory()->count(36)->create(['title' => 'Sensor', 'type_id' => $type->id]);
    $last = ComponentItem::factory()->create(['title' => 'Sensor Last', 'type_id' => $type->id]);
    $link = route('frontend.inventory.item', ['components', $last->id]);

    $all = $this->get('/inventory/search?keywords=sensor&page=2')->assertOk()
      ->assertSee('View all')->assertDontSee($link);
    $this->assertSame(12, substr_count($all->getContent(), '/inventory/components/item/'));

    $this->get('/inventory/search?keywords=sensor&kind=components')
      ->assertDontSee($link)->assertSee('keywords=sensor&amp;kind=components&amp;page=2', false);
    $this->get('/inventory/search?keywords=sensor&kind=components&page=2')
      ->assertSee($link)->assertSee('All kinds');
  }

  public function test_an_unknown_kind_returns_404()
  {
    $this->get('/inventory/search?keywords=a&kind=machines')->assertNotFound();
    $this->get('/inventory/search?keywords=a&kind[]=components')->assertNotFound();
  }

  public function test_the_search_box_is_on_the_intranet_and_browse_pages()
  {
    $action = 'action="' . route('frontend.inventory.search') . '"';

    $this->get('/inventory/components')->assertSee($action, false);
    $this->actingAs(User::factory()->user()->create());
    $this->get('/intranet')->assertSee($action, false);
  }

  public function test_prices_are_not_shown_or_searched()
  {
    ComponentItem::factory()->create(['title' => 'Costly Part', 'price' => 4321.5]);

    $this->get('/inventory/search?keywords=costly')->assertSee('Costly Part')->assertDontSee('4321.5');
    $this->get('/inventory/search?keywords=4321')->assertDontSee('Costly Part');
  }
}
