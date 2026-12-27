<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Applicant;
use App\Models\CourseRegistration;
use App\Models\Invoice;
use App\Models\Student;
use App\Services\DocumentVerifier;
use App\Services\GpaCalculator;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public page reached by scanning a document's QR code. Shows only what is needed to confirm
 * the document is genuine and current; nothing a holder would not already show by handing it over.
 */
class VerifyController extends Controller
{
    public function show(string $code, GpaCalculator $gpa): Response
    {
        $decoded = DocumentVerifier::decode($code);
        $result = $decoded ? $this->lookup(...$decoded, gpa: $gpa) : null;

        return Inertia::render('Verify', [
            'valid' => (bool) $result,
            'document' => $decoded ? DocumentVerifier::TYPES[$decoded[0]] : null,
            'details' => $result['details'] ?? [],
            'warning' => $result['warning'] ?? null,
            'photoUrl' => ($result['photo'] ?? false) ? route('verify.photo', $code) : null,
            'checkedAt' => now()->format('j M Y, g:i a'),
        ]);
    }

    /** The holder's passport photo, so an invigilator can match the face to the exam card. */
    public function photo(string $code): StreamedResponse
    {
        $decoded = DocumentVerifier::decode($code) ?? abort(404);
        $path = $this->holder(...$decoded)?->photo_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=600']);
    }

    private function holder(string $type, string $ref): Student|Applicant|null
    {
        return match ($type) {
            'receipt' => Invoice::where('reference', $ref)->first()?->payable,
            'exam_card', 'course_form', 'schedule' => Student::find((int) explode('-', $ref)[0]),
            'student_form' => Student::find((int) last(explode('-', $ref))),
            'application', 'acknowledgement', 'admission_letter' => Applicant::find((int) $ref),
            'statement', 'transcript' => Student::find((int) $ref),
            default => null,
        };
    }

    private function lookup(string $type, string $ref, GpaCalculator $gpa): ?array
    {
        return match ($type) {
            'receipt' => $this->receipt($ref),
            'exam_card', 'course_form', 'schedule' => $this->registration($type, $ref),
            'student_form' => $this->studentForm($ref),
            'application', 'acknowledgement', 'admission_letter' => $this->applicant($type, (int) $ref),
            'statement', 'transcript' => $this->results((int) $ref, $gpa),
            default => null,
        };
    }

    private function receipt(string $reference): ?array
    {
        $invoice = Invoice::query()->where('reference', $reference)->with(['payable', 'session'])->first();
        if (! $invoice) {
            return null;
        }

        return [
            'details' => [
                ['Receipt number', $invoice->reference],
                ['Paid by', $invoice->payable?->full_name],
                [$invoice->payable_type === 'student' ? 'Matric number' : 'Application number', $invoice->payable?->matric_no ?? $invoice->payable?->application_no],
                ['Payment for', $invoice->purpose_label.', '.$invoice->session->name],
                ['Amount', '₦'.number_format($invoice->amount)],
                ['Status', $invoice->status === 'paid' ? 'Paid on '.$invoice->paid_at?->format('j M Y') : ucfirst($invoice->status)],
            ],
            'warning' => $invoice->status === 'paid' ? null : 'This invoice has not been paid.',
        ];
    }

    private function registration(string $type, string $ref): ?array
    {
        [$studentId, $sessionId] = array_map('intval', explode('-', $ref) + [1 => 0]);
        $student = Student::with('programme')->find($studentId);
        $session = AcademicSession::find($sessionId);
        if (! $student || ! $session) {
            return null;
        }

        $regs = CourseRegistration::query()->where('student_id', $student->id)->where('session_id', $session->id)->with('course:id,code,units')->get();
        $paid = $student->hasPaidFeesFor($session);

        return [
            'photo' => true,
            'details' => [
                ['Name', $student->full_name],
                ['Matric number', $student->matric_no],
                ['Programme', $student->programme->display_name.', '.$student->current_level.' level'],
                ['Session', $session->name],
                ['Courses registered', $regs->count().' courses, '.$regs->sum(fn ($r) => $r->course->units).' units'],
                ['School fees', $paid ? 'Paid' : 'Not paid'],
                ['Student status', ucfirst($student->status)],
            ],
            'warning' => match (true) {
                $student->status !== 'active' => 'This student is not currently active ('.$student->status.').',
                in_array($type, ['exam_card', 'schedule'], true) && ! $paid => 'School fees for this session are not fully paid.',
                default => null,
            },
        ];
    }

    private function studentForm(string $ref): ?array
    {
        $parts = explode('-', $ref);
        $student = Student::with('programme')->find((int) array_pop($parts));
        $form = implode('-', $parts);
        if (! $student || ! array_key_exists($form, \App\Http\Controllers\Student\FormsController::FORMS)) {
            return null;
        }

        return [
            'photo' => true,
            'details' => [
                ['Form', \App\Http\Controllers\Student\FormsController::FORMS[$form]],
                ['Name', $student->full_name],
                ['Matric number', $student->matric_no],
                ['Programme', $student->programme->display_name.', '.$student->current_level.' level'],
                ['Student status', ucfirst($student->status)],
            ],
            'warning' => $student->status === 'active' ? null : 'This student is not currently active ('.$student->status.').',
        ];
    }

    private function applicant(string $type, int $id): ?array
    {
        $a = Applicant::with(['programme', 'admittedProgramme', 'session'])->find($id);
        if (! $a) {
            return null;
        }

        $statusText = [
            'draft' => 'Not submitted', 'submitted' => 'Submitted', 'under_review' => 'Under screening',
            'admitted' => 'Offered admission', 'not_admitted' => 'Not offered admission', 'accepted' => 'Admission accepted',
        ][$a->status] ?? $a->status;

        return [
            'photo' => true,
            'details' => array_values(array_filter([
                ['Name', $a->full_name],
                ['Application number', $a->application_no],
                $a->jamb_no ? ['JAMB number', $a->jamb_no] : null,
                ['Session', $a->session->name],
                $type === 'admission_letter'
                    ? ['Admitted into', $a->admittedProgramme?->display_name ?? '—']
                    : ['Programme applied for', $a->programme?->display_name ?? '—'],
                ['Current status', $statusText],
            ])),
            'warning' => $type === 'admission_letter' && ! in_array($a->status, ['admitted', 'accepted'], true)
                ? 'This applicant does not currently hold an offer of admission.'
                : null,
        ];
    }

    private function results(int $id, GpaCalculator $gpa): ?array
    {
        $student = Student::with('programme')->find($id);
        if (! $student) {
            return null;
        }
        $standing = $student->latestStanding();

        return [
            'details' => [
                ['Name', $student->full_name],
                ['Matric number', $student->matric_no],
                ['Programme', $student->programme->display_name],
                ['CGPA today', $standing ? number_format($standing->cgpa, 2).' ('.$gpa->degreeClass($standing->cgpa).')' : 'No published results'],
                ['Units earned', $standing?->ctce ?? 0],
                ['Student status', ucfirst($student->status)],
            ],
            'warning' => 'Compare the CGPA on the printout with the CGPA above. Results may have changed since printing.',
        ];
    }
}
