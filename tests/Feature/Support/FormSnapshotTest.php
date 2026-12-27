<?php

namespace Tests\Feature\Support;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * HTML produced by every Form:: method the views use (plan.md step 1e).
 * The in-app replacement must keep these identical.
 *
 * Regenerate with UPDATE_SNAPSHOTS=1, then review the diff of the JSON file.
 */
class FormSnapshotTest extends TestCase
{
  private const SNAPSHOT = __DIR__ . '/../../fixtures/form-snapshots.json';

  private function snippets(): array
  {
    $model = "new \Illuminate\Support\Fluent(['name' => 'From <model>', 'kind' => 'b'])";

    return [
      'open post' => "Form::open(['url' => '/things', 'method' => 'post', 'class' => 'container', 'id' => 'thing-form'])",
      'open put with files' => "Form::open(['url' => '/things/1', 'method' => 'put', 'files' => true])",
      'open delete' => "Form::open(['url' => '/things/1', 'method' => 'delete', 'class' => 'd-inline'])",
      'model binding' => "Form::model({$model}, ['url' => '/things/1', 'method' => 'PUT']) . Form::text('name') . Form::select('kind', ['a' => 'A', 'b' => 'B']) . Form::close()",
      'close' => 'Form::close()',
      'label' => "Form::label('name', 'Name <b>&</b>', ['class' => 'form-label'])",
      'label without value' => "Form::label('first_name')",
      'text' => "Form::text('name', 'a \"quoted\" <value>', ['class' => 'form-control', 'required' => true])",
      'textarea' => "Form::textarea('message', 'a <b>', ['class' => 'form-control', 'rows' => 3])",
      'email' => "Form::email('email', 'a@example.com', ['class' => 'form-control'])",
      'url' => "Form::url('link', 'https://example.com/?a=1&b=2', ['class' => 'form-control'])",
      'number' => "Form::number('credits', 3, ['min' => 0])",
      'date' => "Form::date('published_at', \Carbon\Carbon::parse('2026-01-02 03:04'), ['class' => 'form-control'])",
      'datetimeLocal' => "Form::datetimeLocal('starts_at', \Carbon\Carbon::parse('2026-01-02 03:04'), ['class' => 'form-control'])",
      'file' => "Form::file('file', ['class' => 'form-control', 'required' => true])",
      'hidden' => "Form::hidden('properties', '', ['x-model' => 'JSON.stringify(properties)'])",
      // Options in the third argument count as "checked" and are dropped (current
      // behaviour of the announcement create form).
      'checkbox options as third argument' => "Form::checkbox('enabled', '1', ['class' => 'form-check-input', 'required' => true])",
      'checkbox checked' => "Form::checkbox('enabled', '1', true)",
      'checkbox unchecked' => "Form::checkbox('metadata[active]', 1, false, ['class' => 'form-check-input'])",
      'select' => "Form::select('type', ['a' => 'A <1>', 'b' => 'B'], 'b', ['class' => 'form-select', 'placeholder' => ''])",
      'select collection' => "Form::select('tenant_id', collect([1 => 'One', 2 => 'Two']), 2, ['class' => 'form-select'])",
      'select multiple' => "Form::select('types[]', ['a' => 'A', 'b' => 'B', 'c' => 'C'], ['a', 'c'], ['multiple' => true])",
      'label gives fields an id' => "Form::label('title') . Form::text('title') . Form::textarea('title') . Form::select('title', ['a' => 'A']) . Form::checkbox('title') . Form::close()",
      'open get' => "Form::open(['url' => '/search', 'method' => 'get'])",
      'select null with placeholder' => "Form::select('kind', ['a' => 'A'], null, ['placeholder' => 'Pick'])",
      'select int keys, string value' => "Form::select('version', [0 => 'Old', 1 => 'New'], '0')",
      'explicit value beats model' => "Form::model({$model}, ['url' => '/t']) . Form::text('name', 'explicit') . Form::hidden('kind') . Form::checkbox('name') . Form::checkbox('missing', 1, true) . Form::textarea('name') . Form::close()",
      'submit' => "Form::submit('Create', ['class' => 'btn btn-primary'])",
    ];
  }

  private function render(string $expression): string
  {
    $html = Blade::compileString('{!! ' . $expression . ' !!}');
    ob_start();
    eval('?>' . $html);

    // The CSRF token is random per session.
    return preg_replace('/(name="_token" type="hidden" value=")[^"]*/', '$1TOKEN', ob_get_clean());
  }

  /** @test */
  public function form_helpers_render_the_recorded_html()
  {
    $this->startSession();

    $actual = array_map(fn ($snippet) => $this->render($snippet), $this->snippets());

    if (getenv('UPDATE_SNAPSHOTS')) {
      file_put_contents(self::SNAPSHOT, json_encode($actual, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    }

    $this->assertSame(json_decode(file_get_contents(self::SNAPSHOT), true), $actual);
  }

  /** @test */
  public function form_helpers_repopulate_old_input()
  {
    $this->startSession();
    session()->flashInput(['name' => 'typed before', 'type' => 'a']);
    request()->setLaravelSession(session()->driver());

    $this->assertStringContainsString('value="typed before"', $this->render("Form::text('name', 'default')"));
    $this->assertStringContainsString(
      '<option value="a" selected="selected">',
      $this->render("Form::select('type', ['a' => 'A', 'b' => 'B'], 'b')")
    );
  }

  /** @test */
  public function after_a_failed_submit_old_input_wins_and_cleared_fields_stay_empty()
  {
    $this->startSession();
    request()->setLaravelSession(session()->driver());
    session()->flashInput(['types' => ['b'], 'metadata' => ['code' => 'typed']]);
    view()->share('errors', (new ViewErrorBag())->put('default', new MessageBag(['name' => 'Required'])));

    $model = "new \Illuminate\Support\Fluent(['name' => 'stored', 'active' => 1])";
    $html = $this->render(
      "Form::model({$model}, ['url' => '/t']) . Form::text('name') . Form::checkbox('active') . Form::text('metadata[code]')"
      . " . Form::select('types[]', ['a' => 'A', 'b' => 'B'], ['a'], ['multiple' => true]) . Form::close()"
    );

    $this->assertStringContainsString('<input name="name" type="text">', $html);
    $this->assertStringContainsString('<input name="active" type="checkbox" value="1">', $html);
    $this->assertStringContainsString('<input name="metadata[code]" type="text" value="typed">', $html);
    $this->assertStringContainsString('<option value="b" selected="selected">', $html);
    $this->assertStringNotContainsString('<option value="a" selected', $html);
  }

  /** @test */
  public function the_query_string_does_not_change_field_values()
  {
    $this->startSession();
    request()->merge(['name' => 'INJECTED', 'kind' => 'a', 'active' => '1']);

    $model = "new \Illuminate\Support\Fluent(['name' => 'stored', 'kind' => 'b', 'active' => 0])";
    $html = $this->render(
      "Form::model({$model}, ['url' => '/t']) . Form::text('name') . Form::select('kind', ['a' => 'A', 'b' => 'B'])"
      . " . Form::checkbox('active') . Form::close()"
    );

    $this->assertStringContainsString('value="stored"', $html);
    $this->assertStringContainsString('<option value="b" selected="selected">', $html);
    $this->assertStringNotContainsString('checked', $html);
  }
}


