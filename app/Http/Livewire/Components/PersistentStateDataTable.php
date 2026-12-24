<?php

namespace App\Http\Livewire\Components;

use Illuminate\Support\Facades\Cookie;
use Rappasoft\LaravelLivewireTables\DataTableComponent;

/**
 * Base DataTable component that keeps search, filters, per page and page in a
 * cookie, and restores them when the page is loaded with no query string.
 */
abstract class PersistentStateDataTable extends DataTableComponent
{
  use KeepsTableState;

  /**
   * Settings shared by every table. Subclasses add their own settings here, and
   * must call parent::configure() first.
   */
  public function configure(): void
  {
    $this->setPrimaryKey('id')
      ->setSingleSortingDisabled()
      ->setColumnSelectDisabled()
      // Row actions and formatters need the id and other columns that are not shown.
      ->setAdditionalSelects($this->builder()->getModel()->getTable() . '.*');
  }

  public function booted(): void
  {
    parent::booted();

    if (! $this->stateRestored) {
      $this->restoreState();
      $this->stateRestored = true;
    }
  }

  /**
   * Runs at the end of every request, so the cookie always matches the table.
   */
  public function dehydrate(): void
  {
    $filters = $this->getAppliedFiltersWithValues();

    if (($search = $this->getSearch()) !== null && $search !== '') {
      $filters['search'] = $search;
    }

    Cookie::queue($this->getCookieKey(), json_encode([
      'filters' => $filters,
      'perPage' => $this->perPage,
      'page' => $this->{$this->getComputedPageName()} ?? 1,
    ]), 0);
  }

  protected function restoreState(): void
  {
    $this->restorePerPage(session($this->getTableName() . '-perPage'));

    if (! empty(request()->query())) {
      return;
    }

    $data = json_decode((string) Cookie::get($this->getCookieKey()), true);

    if (! is_array($data)) {
      return;
    }

    foreach ($data['filters'] ?? [] as $key => $value) {
      if ($key === 'search') {
        $this->{$this->getTableName()}['search'] = $value;
      } elseif ($this->getFilterByKey($key)) {
        $this->setFilter($key, $value);
      }
    }

    $this->restorePerPage($data['perPage'] ?? null);

    if (isset($data['page'])) {
      $this->setPage(max(1, (int) $data['page']), $this->getComputedPageName());
    }
  }

  /**
   * Build a stable cookie key that can be overridden per component.
   */
  protected function getCookieKey(): string
  {
    $base = class_basename(static::class);
    $context = $this->getCookieContextKey();

    return $context ? "datatable_state_{$base}_{$context}" : "datatable_state_{$base}";
  }

  /**
   * Optional context to differentiate pages (e.g., taxonomy id).
   */
  protected function getCookieContextKey(): string
  {
    return '';
  }
}
