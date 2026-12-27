<?php

namespace App\Http\Livewire\Backend;

use App\Domains\AcademicProgram\Course\Models\Course;
use App\Http\Livewire\Components\PersistentStateDataTable;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class CourseTable extends PersistentStateDataTable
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
      Column::make("Code", "code")
        ->searchable()->sortable(),
      Column::make("Name", "name")
        ->searchable()->sortable(),
      Column::make('Semester')
        ->label(fn($row) => $row->semester->title),
      Column::make("Academic Program", "academic_program")
        ->sortable()
        ->format(fn($value, $row) => $row->academicProgram()),
      Column::make("Type", "type")
        ->sortable(),
      Column::make("Curriculum", "version")
        ->sortable()
        ->format(fn($value, $row) => $row->version()),
      Column::make("Credits", "credits")
        ->searchable(),
      Column::make("Updated by", "created_by")
        ->sortable()
        ->format(fn($value, $row) => $row->updatedUser->name),
      Column::make("Updated At", "updated_at")
        ->sortable(),
      Column::make('Actions')
        ->label(fn($row) => view('backend.includes.partials.table-actions', [
          'edit' => route('dashboard.courses.edit', $row),
          'delete' => route('dashboard.courses.delete', $row),
        ]))
    ];
  }

  public function builder(): Builder
  {
    return Course::query();
  }

  public function filters(): array
  {
    $academicProgramOptions = ["" => "Any"];
    foreach (Course::getAcademicPrograms() as $key => $value) {
      $academicProgramOptions[$key] = $value;
    }

    $typeOptions = ["" => "Any"];
    foreach (Course::getTypes() as $key => $value) {
      $typeOptions[$key] = $value;
    }

    $versionOptions = ["" => "Any"];
    foreach (Course::getVersions() as $key => $value) {
      $versionOptions[$key] = $value;
    }

    return [
      SelectFilter::make('Academic Program')
        ->options($academicProgramOptions)
        ->filter(fn(Builder $query, $value) => $query->when($value, fn($query) => $query->where('academic_program', $value))),
      SelectFilter::make('Type')
        ->options($typeOptions)
        ->filter(fn(Builder $query, $value) => $query->when($value, fn($query) => $query->where('type', $value))),
      SelectFilter::make('Curriculum', 'version')
        ->options($versionOptions)
        ->filter(fn(Builder $query, $value) => $query->when($value, fn($query) => $query->where('version', $value))),
    ];
  }
}
