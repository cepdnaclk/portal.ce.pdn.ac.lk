<?php

namespace App\Support\Html;

use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * The Form:: helpers used by the views. Field values are resolved from, in
 * order: old input, the given value, then the bound model. The query string is
 * never used, so a crafted link cannot pre-fill an edit form.
 */
class FormBuilder
{
  private $model;

  /** Names passed to label(); fields with these names get a matching id. */
  private array $labels = [];

  public function open(array $options = []): HtmlString
  {
    $method = strtoupper($options['method'] ?? 'POST');

    $attributes = [
      'method' => $method === 'GET' ? 'GET' : 'POST',
      'action' => isset($options['url']) ? url()->to($options['url']) : url()->current(),
      'accept-charset' => 'UTF-8',
    ];

    if (! empty($options['files'])) {
      $options['enctype'] = 'multipart/form-data';
    }

    unset($options['method'], $options['url'], $options['files']);

    $hidden = '';
    if (in_array($method, ['PUT', 'PATCH', 'DELETE'])) {
      $hidden .= '<input name="_method" type="hidden" value="' . $method . '">';
    }
    if ($method !== 'GET') {
      $hidden .= '<input name="_token" type="hidden" value="' . e(csrf_token()) . '">';
    }

    return new HtmlString('<form' . $this->attributes(array_merge($attributes, $options)) . '>' . $hidden);
  }

  public function model($model, array $options = []): HtmlString
  {
    $this->model = $model;

    return $this->open($options);
  }

  public function close(): HtmlString
  {
    $this->model = null;
    $this->labels = [];

    return new HtmlString('</form>');
  }

  public function label(string $name, ?string $value = null, array $options = []): HtmlString
  {
    $this->labels[] = $name;
    $value = $value ?? ucwords(str_replace('_', ' ', $name));

    return new HtmlString(
      '<label' . $this->attributes(array_merge(['for' => $name], $options)) . '>' . e($value) . '</label>'
    );
  }

  public function text(string $name, $value = null, array $options = []): HtmlString
  {
    return $this->input('text', $name, $value, $options);
  }

  public function email(string $name, $value = null, array $options = []): HtmlString
  {
    return $this->input('email', $name, $value, $options);
  }

  public function url(string $name, $value = null, array $options = []): HtmlString
  {
    return $this->input('url', $name, $value, $options);
  }

  public function number(string $name, $value = null, array $options = []): HtmlString
  {
    return $this->input('number', $name, $value, $options);
  }

  public function hidden(string $name, $value = null, array $options = []): HtmlString
  {
    return $this->input('hidden', $name, $value, $options);
  }

  public function date(string $name, $value = null, array $options = []): HtmlString
  {
    $value = $value instanceof DateTimeInterface ? $value->format('Y-m-d') : $value;

    return $this->input('date', $name, $value, $options);
  }

  public function datetimeLocal(string $name, $value = null, array $options = []): HtmlString
  {
    $value = $value instanceof DateTimeInterface ? $value->format('Y-m-d\TH:i') : $value;

    return $this->input('datetime-local', $name, $value, $options);
  }

  public function file(string $name, array $options = []): HtmlString
  {
    return $this->input('file', $name, null, $options);
  }

  public function submit(?string $value = null, array $options = []): HtmlString
  {
    return $this->input('submit', null, $value, $options);
  }

  public function checkbox(string $name, $value = 1, $checked = null, array $options = []): HtmlString
  {
    if ($this->isChecked($name, $value, $checked)) {
      $options['checked'] = 'checked';
    }

    return $this->input('checkbox', $name, $value, $options);
  }

  public function textarea(string $name, $value = null, array $options = []): HtmlString
  {
    $options += ['name' => $name];
    $options += ['cols' => 50, 'rows' => 10];
    $options['id'] = $this->id($name, $options);

    return new HtmlString(
      '<textarea' . $this->attributes($options) . '>' . e((string) $this->value($name, $value)) . '</textarea>'
    );
  }

  public function select(string $name, $list = [], $selected = null, array $options = []): HtmlString
  {
    $selected = $this->value($name, $selected);
    $options['id'] = $this->id($name, $options);
    $options += ['name' => $name];

    $html = '';
    if (isset($options['placeholder'])) {
      $html .= '<option' . $this->attributes(['selected' => $this->selected(null, $selected), 'value' => '']) . '>'
        . e($options['placeholder']) . '</option>';
      unset($options['placeholder']);
    }

    // ponytail: no <optgroup> support, no view passes nested lists.
    foreach ($list as $value => $display) {
      $html .= '<option' . $this->attributes(['value' => $value, 'selected' => $this->selected($value, $selected)]) . '>'
        . e($display) . '</option>';
    }

    return new HtmlString('<select' . $this->attributes($options) . '>' . $html . '</select>');
  }

  private function input(string $type, ?string $name, $value, array $options): HtmlString
  {
    if ($name !== null) {
      $options += ['name' => $name];
    }

    $id = $this->id($name, $options);

    if ($name !== null && ! in_array($type, ['file', 'checkbox'])) {
      $value = $this->value($name, $value);
    }

    return new HtmlString('<input' . $this->attributes(array_merge($options, compact('type', 'value', 'id'))) . '>');
  }

  private function id(?string $name, array $options)
  {
    return array_key_exists('id', $options) ? $options['id'] : (in_array($name, $this->labels) ? $name : null);
  }

  /** "metadata[code]" is stored in old input and models as "metadata.code". */
  private function key(string $name): string
  {
    return str_replace(['.', '[]', '[', ']'], ['_', '', '.', ''], $name);
  }

  private function modelValue(string $name)
  {
    return data_get($this->model, $this->key($name));
  }

  private function value(string $name, $value = null)
  {
    $old = old($this->key($name));

    if (! is_null($old)) {
      return $old;
    }

    // After a failed submit a missing old value means the user cleared the field.
    if (is_null($value) && count(view()->shared('errors', [])) > 0) {
      return null;
    }

    return $value ?? $this->modelValue($name);
  }

  private function isChecked(string $name, $value, $checked): bool
  {
    $old = old($this->key($name));

    // An unchecked box is absent from the old input of a failed submit.
    if (request()->hasSession() && count((array) old()) > 0 && is_null($old)) {
      return false;
    }

    if (is_null($old) && is_null($this->modelValue($name))) {
      return (bool) $checked;
    }

    $posted = $this->value($name, $checked);

    if (is_array($posted)) {
      return in_array($value, $posted);
    }

    return $posted instanceof Collection ? $posted->contains('id', $value) : (bool) $posted;
  }

  private function selected($value, $selected): ?string
  {
    if (is_array($selected)) {
      $isSelected = in_array($value, $selected, true) || in_array((string) $value, $selected, true);
    } elseif ($selected instanceof Collection) {
      $isSelected = $selected->contains($value);
    } elseif (is_int($value) && is_bool($selected)) {
      $isSelected = (bool) $value === $selected;
    } else {
      $isSelected = (string) $value === (string) $selected;
    }

    return $isSelected ? 'selected' : null;
  }

  private function attributes(array $attributes): string
  {
    $html = '';

    foreach ($attributes as $key => $value) {
      if (is_numeric($key)) {
        $html .= ' ' . $value;
      } elseif (is_bool($value) && $key !== 'value') {
        $html .= $value ? ' ' . $key : '';
      } elseif (! is_null($value)) {
        $value = is_array($value) ? implode(' ', $value) : $value;
        $html .= ' ' . $key . '="' . e($value) . '"';
      }
    }

    return $html;
  }
}
