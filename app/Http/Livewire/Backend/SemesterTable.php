<?php

namespace App\Http\Livewire\Backend;

use App\Domains\AcademicProgram\Semester\Models\Semester;
use Illuminate\Database\Eloquent\Builder;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class SemesterTable extends PersistentStateDataTable
{
  public function configure(): void
  {
    parent::configure();

    $this->setPerPageAccepted([25, 50, 100, -1])
      ->setDefaultSort('created_at', 'desc');
  }

  public function columns(): array
  {
    return [
      Column::make("Title", "title")
        ->searchable()->sortable(),
      Column::make("Curriculum", "version")
        ->sortable()
        ->format(fn($value) => Semester::getVersions()[$value] ?? 'Unknown Version'),
      Column::make("Academic Program", "academic_program")
        ->sortable()
        ->format(fn($value, $row) => $row->academicProgram()),
      Column::make("Description", "description")
        ->searchable(),
      Column::make("URL", "url")
        ->sortable()
        ->searchable()
        ->format(fn($value, $row) => sprintf(
          '<a href="https://www.ce.pdn.ac.lk/academics/%s/semesters/%s" target="_blank">/%s</a>',
          e(strtolower($row->academic_program)),
          e($value),
          e($value)
        ))
        ->html(),
      Column::make("Updated by", "created_by")
        ->sortable()
        ->format(fn($value, $row) => $row->updatedUser->name),
      Column::make("Updated At", "updated_at")
        ->sortable(),
      Column::make('Actions')
        ->label(fn($row) => view('backend.includes.partials.table-actions', [
          'edit' => route('dashboard.semesters.edit', $row),
          'delete' => route('dashboard.semesters.delete', $row),
        ]))
    ];
  }

  public function builder(): Builder
  {
    return Semester::query();
  }

  public function filters(): array
  {
    $academicProgramOptions = ["" => "Any"];
    foreach (Semester::getAcademicPrograms() as $key => $value) {
      $academicProgramOptions[$key] = $value;
    }
    $versionOptions = ["" => "Any"];
    foreach (Semester::getVersions() as $key => $value) {
      $versionOptions[$key] = $value;
    }


    return [
      SelectFilter::make('Academic Program')
        ->options($academicProgramOptions)
        ->filter(fn(Builder $query, $value) => $query->when($value, fn($query) => $query->where('academic_program', $value))),
      SelectFilter::make('Curriculum', 'version')
        ->options($versionOptions)
        ->filter(fn(Builder $query, $value) => $query->when($value, fn($query) => $query->where('version', $value))),
    ];
  }
}
