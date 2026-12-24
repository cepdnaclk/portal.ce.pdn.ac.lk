<?php

namespace Tests\Feature\Support;

use Illuminate\Support\Facades\Blade;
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
}
