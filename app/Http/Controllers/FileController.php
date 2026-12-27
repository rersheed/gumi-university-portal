<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves private uploads. Applicants and students see only their own files; staff with
 * the right role see applicants' and students' files. This avoids public storage symlinks,
 * which many shared hosts do not allow.
 */
class FileController extends Controller
{
    /** Anyone working on applications may see an applicant's passport photo. */
    private const SCREENING = ['admissions.view', 'screen.olevel', 'screen.qualifications', 'screen.other',
        'admissions.decide', 'admissions.edit_record', 'admissions.release_photo'];

    public function show(string $kind, int $id): StreamedResponse
    {
        $staff = auth('staff')->user();

        [$path, $allowed] = match ($kind) {
            'applicant-photo' => $this->applicantPhoto($id, $staff),
            'applicant-document' => $this->applicantDocument($id, $staff),
            'student-photo' => $this->studentPhoto($id, $staff),
            'student-signature' => $this->studentSignature($id, $staff),
            'staff-photo' => [Staff::findOrFail($id)->photo_path, (bool) $staff],
        };

        abort_unless($allowed && $path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    private function applicantPhoto(int $id, ?Staff $staff): array
    {
        $applicant = Applicant::findOrFail($id);
        $allowed = (int) auth('applicant')->id() === (int) $applicant->id || $staff?->hasAnyPermission(self::SCREENING);

        return [$applicant->photo_path, $allowed];
    }

    private function applicantDocument(int $id, ?Staff $staff): array
    {
        $doc = ApplicantDocument::findOrFail($id);
        $allowed = (int) auth('applicant')->id() === (int) $doc->applicant_id
            || ($staff && app(\App\Services\AdmissionService::class)->canSeeDocument($staff, $doc->type));

        return [$doc->path, $allowed];
    }

    private function studentSignature(int $id, ?Staff $staff): array
    {
        $student = Student::findOrFail($id);

        return [$student->signature_path, (int) auth('student')->id() === (int) $student->id || (bool) $staff];
    }

    private function studentPhoto(int $id, ?Staff $staff): array
    {
        $student = Student::findOrFail($id);
        $allowed = (int) auth('student')->id() === (int) $student->id || (bool) $staff;

        return [$student->photo_path, $allowed];
    }
}
