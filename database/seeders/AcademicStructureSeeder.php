<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AdmissionOffering;
use App\Models\AdmissionSchool;
use App\Models\AdmissionWindow;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Programme;
use App\Models\ProgrammeCourse;
use Illuminate\Database\Seeder;

/**
 * SAMPLE academic structure for the demonstration. The university has not announced its faculties or programmes;
 * the real ones are entered under Staff portal > Administration. Computer Science carries the sample students.
 */
class AcademicStructureSeeder extends Seeder
{
    /** Sample Computer Science courses: [code, title, units, level, semester, C core / E elective]. */
    public const CSC_COURSES = [
        ['MTH101', 'Elementary Mathematics I', 3, 100, 1, 'C'],
        ['COS101', 'Introduction to Computing Sciences', 3, 100, 1, 'C'],
        ['PHY101', 'General Physics I', 3, 100, 1, 'C'],
        ['STA111', 'Descriptive Statistics', 3, 100, 1, 'C'],
        ['GST111', 'Communication in English', 3, 100, 1, 'C'],
        ['ARB101', 'Basic Arabic', 3, 100, 1, 'C'],
        ['CHM101', 'General Chemistry I', 3, 100, 1, 'E'],
        ['BIO101', 'General Biology I', 3, 100, 1, 'E'],
        ['ECO101', 'Principles of Economics I', 3, 100, 1, 'E'],
        ['SOC101', 'Introduction to Sociology', 3, 100, 1, 'E'],
        ['MTH102', 'Elementary Mathematics II', 3, 100, 2, 'C'],
        ['COS102', 'Problem Solving', 3, 100, 2, 'C'],
        ['PHY102', 'General Physics II', 3, 100, 2, 'C'],
        ['STA112', 'Probability I', 3, 100, 2, 'C'],
        ['GST112', 'Nigerian Peoples and Culture', 3, 100, 2, 'C'],
        ['CHM102', 'General Chemistry II', 3, 100, 2, 'E'],
        ['BIO102', 'General Biology II', 3, 100, 2, 'E'],
        ['ECO102', 'Principles of Economics II', 3, 100, 2, 'E'],
        ['SOC102', 'Introduction to Anthropology', 3, 100, 2, 'E'],
        ['CSC203', 'Discrete Structures', 3, 200, 1, 'C'],
        ['COS201', 'Computer Programming I', 3, 200, 1, 'C'],
        ['IFT211', 'Digital Logic Design', 3, 200, 1, 'C'],
        ['MTH201', 'Mathematical Methods I', 3, 200, 1, 'C'],
        ['ENT211', 'Entrepreneurship and Innovation', 3, 200, 1, 'C'],
        ['SEN201', 'Introduction to Software Engineering', 3, 200, 1, 'C'],
        ['CSC207', 'Introduction to Web Technologies', 3, 200, 1, 'E'],
        ['INS203', 'Systems Analysis and Design', 3, 200, 1, 'E'],
        ['CYB201', 'Introduction to Cybersecurity', 3, 200, 1, 'E'],
        ['CSC209', 'Computer Networks', 3, 200, 1, 'E'],
        ['COS202', 'Computer Programming II', 3, 200, 2, 'C'],
        ['IFT212', 'Computer Architecture and Organisation', 3, 200, 2, 'C'],
        ['MTH202', 'Differential Equations', 3, 200, 2, 'C'],
        ['GST212', 'Philosophy, Logic and Human Existence', 3, 200, 2, 'C'],
        ['CSC204', 'Database Systems', 3, 200, 2, 'C'],
    ];

    public function run(): void
    {
        $divisions = [
            ['Faculty of Health Sciences', 'FHS', [
                ['Nursing Science', 'NSC', [['Nursing Science', 'B.NSc.', 'UG', 5, 'NSC']]],
                ['Public Health', 'PUH', [['Public Health', 'B.Sc.', 'UG', 4, 'PUH']]],
                ['Medical Laboratory Science', 'MLS', [['Medical Laboratory Science', 'B.MLS.', 'UG', 5, 'MLS']]],
            ]],
            ['Faculty of Science and Computing', 'FSC', [
                ['Computer Science', 'CSC', [['Computer Science', 'B.Sc.', 'UG', 4, 'CSC'], ['Cybersecurity', 'B.Sc.', 'UG', 4, 'CYB']]],
                ['Microbiology', 'MCB', [['Microbiology', 'B.Sc.', 'UG', 4, 'MCB']]],
            ]],
            ['Faculty of Arts and Management', 'FAM', [
                ['Arabic and Islamic Studies', 'AIS', [['Islamic Studies', 'B.A.', 'UG', 4, 'ISS'], ['Arabic', 'B.A.', 'UG', 4, 'ARB']]],
                ['Accounting', 'ACC', [['Accounting', 'B.Sc.', 'UG', 4, 'ACC']]],
            ]],
        ];

        foreach ($divisions as [$fname, $fcode, $departments]) {
            $faculty = Faculty::updateOrCreate(['code' => $fcode], ['name' => $fname]);
            foreach ($departments as [$dname, $dcode, $programmes]) {
                $dept = Department::updateOrCreate(['code' => $dcode], ['name' => $dname, 'faculty_id' => $faculty->id]);
                foreach ($programmes as [$pname, $award, $type, $years, $code]) {
                    Programme::updateOrCreate(['code' => $code], [
                        'department_id' => $dept->id, 'name' => $pname, 'award' => $award,
                        'level_type' => $type, 'study_mode' => 'regular', 'duration_years' => $years,
                        'levels' => Programme::defaultLevels($type, $years),
                        'min_units' => 15, 'max_units' => 24, 'is_active' => true,
                    ]);
                }
            }
        }

        AcademicSession::updateOrCreate(['name' => '2025/2026'], [
            'starts_on' => '2025-10-06', 'ends_on' => '2026-08-28', 'is_current' => false, 'current_semester' => 2,
        ]);
        $current = AcademicSession::updateOrCreate(['name' => '2026/2027'], [
            'starts_on' => '2026-10-05', 'ends_on' => '2027-08-27', 'current_semester' => 1,
            'registration_open' => true, 'admission_open' => true,
        ]);
        $current->makeCurrent();

        $this->courses();
        $this->admissionUnits($current);
    }

    /**
     * University directorates do not take applications.
     */
    private function admissionUnits(AcademicSession $current): void
    {
        $form = AdmissionSchool::updateOrCreate(['code' => 'UGA'], [
            'slug' => 'undergraduate', 'kind' => 'school', 'accepts_applications' => true, 'parent_id' => null,
            'name' => 'Undergraduate Admissions',
            'audience' => 'UTME and Direct Entry applicants',
            'summary' => "Sample admission form for first-degree programmes. You need five O'level credits, including English Language and "
                ."Mathematics, in not more than two sittings, and a UTME result or a Direct Entry qualification.",
            'entry_modes' => ['UTME', 'DE'], 'sort' => 1,
        ]);
        AdmissionWindow::firstOrCreate(
            ['session_id' => $current->id, 'admission_school_id' => $form->id],
            ['is_open' => $current->admission_open],
        );

        // Re-running the seeder does not reopen a programme the director has closed.
        foreach ($form->candidateProgrammes()->pluck('id') as $programmeId) {
            AdmissionOffering::firstOrCreate(
                ['session_id' => $current->id, 'admission_school_id' => $form->id, 'programme_id' => $programmeId],
                ['is_open' => true],
            );
        }

        foreach ([
            ['DBR', 'bursary', 'Directorate of Bursary', 'University bursary. Sets fee rules and sees every payment.'],
            ['DAP', 'academic-planning', 'Directorate of Academic Planning', 'Academic planning for programmes, sessions and the university calendar.'],
            ['DAD', 'admission', 'Directorate of Admission', 'University admissions office. Its director and ICT assistant can open any application form.'],
        ] as $i => [$code, $slug, $name, $summary]) {
            AdmissionSchool::updateOrCreate(['code' => $code], [
                'slug' => $slug, 'kind' => 'directorate', 'accepts_applications' => false, 'parent_id' => null,
                'name' => $name, 'audience' => 'University directorate', 'summary' => $summary,
                'entry_modes' => [], 'sort' => 20 + $i,
            ]);
        }
    }

    private function courses(): void
    {
        $dept = Department::where('code', 'CSC')->value('id');
        $programme = Programme::where('code', 'CSC')->firstOrFail();

        foreach (self::CSC_COURSES as [$code, $title, $units, $level, $sem, $status]) {
            $course = Course::updateOrCreate(['code' => $code], [
                'title' => $title, 'units' => $units, 'level' => $level, 'semester' => $sem, 'department_id' => $dept,
            ]);
            ProgrammeCourse::updateOrCreate(
                ['programme_id' => $programme->id, 'course_id' => $course->id],
                ['level' => $level, 'semester' => $sem, 'status' => $status]
            );
        }
    }
}
