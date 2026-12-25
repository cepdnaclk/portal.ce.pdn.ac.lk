<?php

namespace App\Http\Livewire\Components;

/**
 * Page size and search handling shared by every data table.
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
   */
  protected function restorePageSize(): void
  {
    $this->perPage = $this->getDefaultPerPage();
    $this->restorePerPage(session($this->getTableName() . '-perPage'));
  }

  /**
   * The library would re-apply the page size from the session on every render.
   * All tables share that session key, so it is only read on the first load.
   */
  public function setupPagination(): void
  {
    if (! in_array($this->perPage, $this->getPerPageAccepted(), true)) {
      $this->setPerPage($this->getDefaultPerPage());
    }
  }

  private function restorePerPage($perPage): void
  {
    if (in_array((int) $perPage, $this->getPerPageAccepted(), true)) {
      $this->perPage = (int) $perPage;
    }
  }
}
