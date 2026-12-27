<?php

namespace Tests\Unit\Http\Livewire\Backend;

use App\Http\Livewire\Backend\ExpandableInfoCard;
use Livewire\Livewire;
use Tests\TestCase;

class ExpandableInfoCardTest extends TestCase
{
  /** @test */
  public function it_renders_collapsed_and_toggles_open_and_closed()
  {
    Livewire::test(ExpandableInfoCard::class, ['title' => 'Card title', 'description' => 'Card description'])
      ->assertSee('Card title')
      ->assertSee('Card description')
      ->assertSet('isExpanded', false)
      ->call('toggleInfo')
      ->assertSet('isExpanded', true)
      ->assertSeeHtml('collapse mt-2 show')
      ->call('toggleInfo')
      ->assertSet('isExpanded', false)
      ->assertDontSeeHtml('collapse mt-2 show');
  }
}
