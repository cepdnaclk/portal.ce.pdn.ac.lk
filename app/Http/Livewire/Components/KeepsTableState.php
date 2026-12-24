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

  public function booted(): void
  {
    parent::booted();

    if (! $this->stateRestored) {
      $this->restorePerPage(session($this->getTableName() . '-perPage'));
      $this->stateRestored = true;
    }
  }

  public function getSearch(): ?string
  {
    $search = parent::getSearch();

    return $search === null ? null : trim($search);
  }

  /**
   * The library would re-apply the page size from the session on every render.
   * All tables share that session key, so it is only read on the first load.
   */
  public function setupPagination(): void
  {
    if (! in_array($this->perPage, $this->getPerPageAccepted(), true)) {
      $this->setPerPage($this->getPerPageAccepted()[0]);
    }
  }

  private function restorePerPage($perPage): void
  {
    if (in_array((int) $perPage, $this->getPerPageAccepted(), true)) {
      $this->perPage = (int) $perPage;
    }
  }
}
