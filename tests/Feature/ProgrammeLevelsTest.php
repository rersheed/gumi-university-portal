<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Programme;
use App\Models\Staff;
use App\Models\Student;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\ReferenceSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Each programme has the levels the admin sets; student levels are edited one by one or moved in bulk. */
class ProgrammeLevelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([ReferenceSeeder::class, AcademicStructureSeeder::class, StaffSeeder::class]);
    }

    private function staff(string $no): Staff
    {
        return Staff::where('staff_no', $no)->firstOrFail();
    }

    private function mba(): Programme
    {
        return Programme::where('code', 'MBA')->firstOrFail();
    }

    private function student(int $level, string $status = 'active'): Student
    {
        static $n = 3000;
        $n++;

        return Student::create([
            'matric_no' => "SAGU/26/MBA/{$n}", 'surname' => 'Level', 'first_name' => "Test{$n}", 'password' => 'Secret123',
            'programme_id' => $this->mba()->id, 'entry_session_id' => AcademicSession::current()->id,
            'entry_level' => 700, 'current_level' => $level, 'entry_mode' => 'PG', 'status' => $status,
        ]);
    }

    public function test_the_admin_sets_the_levels_of_a_programme(): void
    {
        $mba = $this->mba();
        $this->assertSame([700, 800], $mba->levelList());
        $this->assertSame(700, $mba->entryLevel('PG'));
        $this->assertSame(800, $mba->finalLevel());

        $fields = $mba->only(['department_id', 'name', 'code', 'award', 'level_type', 'study_mode', 'duration_years', 'min_units', 'max_units', 'is_active']);
        $admin = $this->staff('SP/1001');
        $this->actingAs($admin, 'staff')->put("/staff/setup/programmes/{$mba->id}", [...$fields, 'levels' => []])->assertSessionHasErrors('levels');
        $this->actingAs($admin, 'staff')->put("/staff/setup/programmes/{$mba->id}", [...$fields, 'levels' => [700, 1000]])->assertSessionHasErrors('levels.1');
        $this->actingAs($admin, 'staff')->put("/staff/setup/programmes/{$mba->id}", [...$fields, 'levels' => ['900', 700, 800, 700]])->assertSessionHasNoErrors();

        $this->assertSame([700, 800, 900], $mba->refresh()->levelList());
        $this->assertSame(900, $mba->finalLevel());

        // A four-year degree starts at 100, and Direct Entry at its second level.
        $degree = new Programme(['level_type' => 'UG', 'duration_years' => 4, 'levels' => [100, 200, 300, 400]]);
        $this->assertSame(100, $degree->entryLevel('UTME'));
        $this->assertSame(200, $degree->entryLevel('DE'));
    }

    public function test_a_student_level_must_be_one_of_the_programme_levels(): void
    {
        $student = $this->student(700);
        $edit = fn (int $level) => $this->actingAs($this->staff('SP/1014'), 'staff')->put("/staff/students/{$student->id}", [
            'matric_no' => $student->matric_no, 'surname' => 'Level', 'first_name' => 'Test', 'status' => 'active',
            'current_level' => $level, 'programme_id' => $student->programme_id, 'residency' => 'indigene', 'reason' => 'Correction',
        ]);

        $edit(300)->assertSessionHasErrors('current_level');
        $edit(800)->assertSessionHasNoErrors();
        $this->assertSame(800, $student->refresh()->current_level);

        $this->actingAs($this->staff('SP/1014'), 'staff')->get("/staff/students/{$student->id}")->assertRedirect();
        $this->actingAs($this->staff('SP/1014'), 'staff')->followingRedirects()->get("/staff/students/{$student->id}")
            ->assertInertia(fn (Assert $p) => $p->where('programmes', fn ($list) => collect($list)->firstWhere('name', 'Business Administration')['levels'] === [700, 800]));
    }

    public function test_students_are_moved_to_another_level_in_one_step(): void
    {
        $a = $this->student(700);
        $b = $this->student(700);
        $deferred = $this->student(700, 'deferred');
        $already = $this->student(800);
        $registry = $this->staff('SP/1014');

        $this->actingAs($registry, 'staff')->get('/staff/students')->assertInertia(fn (Assert $p) => $p
            ->where('canMoveLevels', true)
            ->where("levelCounts.{$this->mba()->id}.700", 2)
            ->where('levels', config('university.levels')));

        $move = fn (Staff $who, array $data) => $this->actingAs($who, 'staff')->post('/staff/students-levels', ['programme_id' => $this->mba()->id, 'reason' => 'End of year one', ...$data]);

        $move($this->staff('SP/1214'), ['from_level' => 700, 'to_level' => 800])->assertForbidden(); // an lecturer cannot edit students
        $move($registry, ['from_level' => 700, 'to_level' => 300])->assertSessionHasErrors('to_level'); // not an MBA level
        $move($registry, ['from_level' => 700, 'to_level' => 700])->assertSessionHasErrors();
        $move($registry, ['from_level' => 700, 'to_level' => 800, 'reason' => ''])->assertSessionHasErrors('reason');

        $move($registry, ['from_level' => 700, 'to_level' => 800])->assertSessionHas('success', fn ($m) => str_starts_with($m, '2 '));
        $this->assertSame([800, 800, 700, 800], [$a->refresh()->current_level, $b->refresh()->current_level, $deferred->refresh()->current_level, $already->refresh()->current_level]);
        $this->assertTrue(\App\Models\AuditLog::query()->where('action', 'students.level_moved')->exists());

        $move($registry, ['from_level' => 700, 'to_level' => 800])->assertSessionHas('error'); // nobody active left at 700
    }
}
