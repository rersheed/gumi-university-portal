<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Student;
use App\Services\DocumentVerifier;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Printable forms from the old portal's Profile menu: Medical form, Student Information Form (SIF),
 * Matriculation oath form and the Admission letter. Each carries a QR code.
 */
class FormsController extends Controller
{
    public const FORMS = [
        'medical' => 'Medical examination form',
        'sif' => 'Student information form',
        'oath' => 'Matriculation oath form',
        'admission-letter' => 'Admission letter',
    ];

    public function show(Request $request, string $form): Response
    {
        abort_unless(array_key_exists($form, self::FORMS), 404);

        /** @var Student $student */
        $student = $request->user('student')->load([
            'programme.department.faculty', 'profile', 'state', 'lga', 'entrySession', 'schools', 'applicant.admittedProgramme',
        ]);
        $p = $student->profile;

        return Inertia::render('Student/PrintForm', [
            'form' => $form,
            'title' => self::FORMS[$form],
            'verifyUrl' => DocumentVerifier::url('student_form', $form.'-'.$student->id),
            'student' => [
                'name' => $student->full_name,
                'matric_no' => $student->matric_no,
                'gender' => $student->gender,
                'date_of_birth' => $student->date_of_birth?->format('j M Y'),
                'email' => $student->email,
                'phone' => $student->phone,
                'programme' => $student->programme->display_name,
                'duration' => $student->programme->duration_years,
                'department' => $student->programme->department->name,
                'faculty' => $student->programme->department->faculty->name,
                'level' => $student->current_level,
                'entry_session' => $student->entrySession?->name,
                'entry_mode' => $student->entry_mode,
                'entry_level' => $student->entry_level,
                'origin' => trim(($student->lga?->name ? $student->lga->name.', ' : '').($student->state?->name ?? '')),
                'religion' => $p?->religion,
                'marital_status' => $p?->marital_status,
                'contact_address' => $p?->contact_address,
                'permanent_address' => $p?->permanent_address,
                'nok' => $p ? array_filter([$p->nok_name, $p->nok_relationship, $p->nok_phone, $p->nok_address]) : [],
                'sponsor' => $p ? array_filter([$p->sponsor_name, $p->sponsor_relationship, $p->sponsor_phone]) : [],
                'schools' => $student->schools->map->only(['name', 'qualification', 'from_year', 'to_year']),
                'photo_url' => $student->photo_path ? route('files.show', ['student-photo', $student->id]) : null,
                'signature_url' => $student->signature_path ? route('files.show', ['student-signature', $student->id]) : null,
                'admission_date' => $student->applicant?->admitted_at?->format('j F Y'),
                'application_no' => $student->applicant?->application_no,
            ],
            'oath' => $form === 'oath' ? Page::text('matriculation-oath')?->body : null,
            'printedAt' => now()->format('j M Y'),
        ]);
    }
}
