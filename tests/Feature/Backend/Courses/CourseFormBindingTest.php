<?php

namespace Tests\Feature\Backend\Courses;

use App\Domains\AcademicProgram\Course\Models\Course;
use App\Http\Livewire\Backend\CreateCourses;
use App\Http\Livewire\Backend\PrerequisiteSelector;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Livewire 3 sends nothing to the server until an action unless a binding says so.
 */
class CourseFormBindingTest extends TestCase
{
  /** @test */
  public function selects_that_drive_other_fields_update_live()
  {
    $this->loginAsCourseManager();

    $form = Livewire::test(CreateCourses::class);

    foreach (['academicProgram', 'version', 'semester', 'type'] as $field) {
      $form->assertSeeHtml('wire:model.live="' . $field . '"');
    }
  }

  /** @test */
  public function choosing_a_prerequisite_tells_the_form()
  {
    $course = Course::factory()->create();

    Livewire::test(PrerequisiteSelector::class, ['academic_program' => $course->academic_program, 'prerequisites' => []])
      ->call('courseSelected', $course->id)
      ->assertDispatched('prerequisitesUpdated');
  }
}
