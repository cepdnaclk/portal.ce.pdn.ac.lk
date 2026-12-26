<?php

namespace App\Http\Livewire\Components;

/**
 * Page size, search and sort handling shared by every data table.
 */
trait KeepsTableState
{
  /**
   * Set once saved state has been applied, so later requests don't overwrite
   * what the user has changed since.
   */
  public bool $stateRestored = false;

  /**
   * Runs on every request, after mount() and after the library has run configure().
   */
  public function bootedKeepsTableState(): void
  {
    $this->setTrimSearchStringEnabled();

    if (! $this->stateRestored) {
      $this->restoreState();
      $this->stateRestored = true;
    }
  }

  protected function restoreState(): void
  {
    $this->restorePageSize();
  }

  /**
   * The library picks a page size before configure() has said which are accepted.
   * A size in the URL wins over the one saved in the session.
   */
  protected function restorePageSize(): void
  {
    $this->perPage = $this->getDefaultPerPage();
    $this->restorePerPage(session($this->getPerPageKey()));
    $this->restorePerPage(request()->query($this->getQueryStringAlias() . 'perPage'));
  }

  /**
   * The library would re-apply the page size from its own session key on every
   * render. All tables share that key, so it is not used.
   */
  public function setupPagination(): void
  {
    if (! in_array($this->perPage, $this->getPerPageAccepted(), true)) {
      $this->setPerPage($this->getDefaultPerPage());
    }
  }

  /**
   * Replaces the library's version, which saves the size under a key shared by
   * all tables. Livewire turns an empty page size into null.
   */
  public function updatedPerPage(int|string|null $value): void
  {
    $this->perPage = $this->getDefaultPerPage();
    $this->restorePerPage($value);

    session([$this->getPerPageKey() => $this->perPage]);
    $this->resetPage($this->getComputedPageName());
  }

  /**
   * The library keeps the default sort as if the user had picked it, so another
   * column would only break ties. Drop it on the first click on another column.
   */
  public function sortBy(string $columnSelectName): ?string
  {
    $default = [(string) $this->getDefaultSortColumn() => $this->getDefaultSortDirection()];

    if ($this->getSorts() === $default && ! $this->hasSort($columnSelectName)) {
      $this->clearSorts();
    }

    return parent::sortBy($columnSelectName);
  }

  private function getPerPageKey(): string
  {
    return class_basename(static::class) . '-perPage';
  }

  private function restorePerPage($perPage): void
  {
    if (in_array((int) $perPage, $this->getPerPageAccepted(), true)) {
      $this->perPage = (int) $perPage;
    }
  }
}
