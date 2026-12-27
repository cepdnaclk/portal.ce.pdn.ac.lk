<?php

namespace Tests\Feature\Backend\Courses;

use App\Domains\AcademicProgram\Course\Models\Course;
use App\Domains\AcademicProgram\Semester\Models\Semester;
use App\Http\Livewire\Backend\CreateCourses;
use App\Http\Livewire\Backend\EditCourses;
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
  public function marks_and_time_allocation_update_live()
  {
    $this->loginAsCourseManager();

    Livewire::test(EditCourses::class, ['course' => $this->course()])
      ->assertSeeHtml("\$wire.entangle('marks_allocation').live")
      ->assertSeeHtml("\$wire.entangle('time_allocation').live");
  }

  /** @test */
  public function a_course_is_not_saved_until_its_marks_total_100()
  {
    $this->loginAsCourseManager();
    $course = $this->course();
    $before = $course->fresh()->marks_allocation;

    $form = Livewire::test(EditCourses::class, ['course' => $course])
      ->set('marks_allocation', ['practicals' => 40, 'end_exam' => 50])
      ->call('update')
      ->assertHasErrors('marks_allocation.total')
      ->assertSet('code', $course->code)
      ->assertNoRedirect();

    $this->assertSame($before, $course->fresh()->marks_allocation);

    $form->set('marks_allocation', ['practicals' => 50, 'end_exam' => 50])
      ->assertSet('canUpdate', true)
      ->call('update')
      ->assertRedirect(route('dashboard.courses.index'));

    $this->assertSame(['practicals' => 50, 'end_exam' => 50], json_decode($course->fresh()->marks_allocation, true));
  }

  private function course(): Course
  {
    $semester = Semester::factory()->create(['academic_program' => 'undergraduate', 'version' => 1]);

    return Course::factory()->create(['academic_program' => 'undergraduate', 'version' => 1, 'semester_id' => $semester->id]);
  }

  /** @test */
  public function choosing_a_prerequisite_tells_the_form()
  {
    $course = Course::factory()->create();

    Livewire::test(PrerequisiteSelector::class, ['academic_program' => $course->academic_program, 'prerequisites' => []])
      ->call('courseSelected', $course->id)
      ->assertDispatched('prerequisitesUpdated');
  }

  /** @test */
  public function an_invalid_module_keeps_the_form_and_shows_the_message()
  {
    $this->loginAsCourseManager();
    $module = ['id' => 1, 'name' => 'Intro', 'description' => 'Text', 'time_allocation' => ['lectures' => 1.5]];

    foreach ([[EditCourses::class, ['course' => $this->course()], 'update'], [CreateCourses::class, [], 'submit']] as [$class, $params, $save]) {
      Livewire::test($class, $params)
        ->set('name', 'Kept name')
        ->set('formStep', 3)
        ->set('modules', [$module])
        ->call($save)
        ->assertHasErrors('modules.0.time_allocation.lectures')
        ->assertSet('formStep', 3)
        ->assertSet('name', 'Kept name')
        ->assertSeeHtml('alert alert-danger');
    }
  }
}
