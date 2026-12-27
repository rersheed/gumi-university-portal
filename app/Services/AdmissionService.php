<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\AuditLog;
use App\Models\Programme;
use App\Models\ScreeningReview;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdmissionService
{
    public function __construct(private MatricNumberGenerator $matric)
    {
    }

    /** Records a reviewer's decision at a screening stage and moves the application along. */
    public function review(Applicant $applicant, Staff $staff, string $stage, string $decision, ?string $comment, ?int $programmeId = null): void
    {
        DB::transaction(function () use ($applicant, $staff, $stage, $decision, $comment, $programmeId) {
            ScreeningReview::create([
                'applicant_id' => $applicant->id,
                'stage' => $stage,
                'decision' => $decision,
                'comment' => $comment,
                'staff_id' => $staff->id,
            ]);

            if ($stage === 'admissions' && $decision === 'approved') {
                $applicant->update([
                    'status' => 'admitted',
                    'admitted_programme_id' => $programmeId ?: $applicant->programme_id,
                    'admitted_at' => now(),
                ]);
            } elseif ($decision === 'rejected' && $stage === 'admissions') {
                $applicant->update(['status' => 'not_admitted']);
            } elseif ($applicant->status === 'submitted') {
                $applicant->update(['status' => 'under_review']);
            }

            AuditLog::record("screening.{$stage}.{$decision}", $applicant, ['comment' => $comment]);
        });

        app(Notifier::class)->screeningDecision($applicant->refresh(), $stage, $decision, $comment);
    }

    /** Checks that replaced the single "documents" stage; an old "documents" approval counts for all three. */
    public const DOCUMENT_CHECKS = ['olevel', 'qualifications', 'other'];

    /** @return array<string, array{label: string, permission: string, after: array, documents?: array, olevels?: bool, photo?: bool}> */
    public function stages(): array
    {
        return config('university.screening_stages');
    }

    /**
     * The latest decision on each check: approved, query, rejected or null (not yet looked at).
     *
     * @return array<string, ?string>
     */
    public function decisions(Applicant $applicant): array
    {
        $latest = $applicant->reviews->sortBy('id')->groupBy('stage')->map(fn ($rows) => $rows->last()->decision);
        $legacy = $latest->get('documents');

        return collect($this->stages())->mapWithKeys(fn ($stage, $key) => [
            $key => $latest->get($key) ?? (in_array($key, self::DOCUMENT_CHECKS, true) ? $legacy : null),
        ])->all();
    }

    /**
     * Checks that can be decided now: not yet approved, with every earlier check approved.
     * If any check has been rejected, the admission decision opens too so the applicant can be formally refused.
     *
     * @return string[]
     */
    public function openStages(Applicant $applicant): array
    {
        if (! in_array($applicant->status, ['submitted', 'under_review'], true)) {
            return [];
        }

        $decisions = $this->decisions($applicant);
        $approved = fn ($key) => ($decisions[$key] ?? null) === 'approved';

        $open = collect($this->stages())
            ->filter(fn ($stage, $key) => ! $approved($key) && collect($stage['after'] ?? [])->every($approved))
            ->keys();

        if (in_array('rejected', $decisions, true) && array_key_exists('admissions', $this->stages())) {
            $open->push('admissions');
        }

        return $open->unique()->values()->all();
    }

    /** The first check an application is waiting on, or null once a final decision is made. */
    public function pendingStage(Applicant $applicant): ?string
    {
        return $this->openStages($applicant)[0] ?? null;
    }

    /** Checks this staff member holds the permission for. */
    public function stagesFor(Staff $staff): array
    {
        return collect($this->stages())->filter(fn ($stage) => $staff->hasPermission($stage['permission']))->keys()->all();
    }

    /** Whether the member may see every document, or only those of the checks they perform. */
    public function seesWholeApplication(Staff $staff): bool
    {
        return $staff->hasAnyPermission(['admissions.view', 'admissions.decide', 'admissions.edit_record']);
    }

    /** The check that covers an uploaded document type ("other" for anything not listed). */
    public function stageForDocument(string $type): string
    {
        foreach ($this->stages() as $key => $stage) {
            if (in_array($type, $stage['documents'] ?? [], true)) {
                return $key;
            }
        }

        return 'other';
    }

    public function canSeeDocument(Staff $staff, string $type): bool
    {
        return $this->seesWholeApplication($staff)
            || $staff->hasPermission($this->stages()[$this->stageForDocument($type)]['permission'] ?? 'screen.other');
    }

    /**
     * Turns an admitted applicant who has paid acceptance (where a fee is set) into a student. The student signs in with the
     * application number until school fees are paid, when MatricNumberGenerator::issueFor gives the matric number.
     * Their applicant password carries over, so they log in to the student portal with the same password.
     */
    public function accept(Applicant $applicant): Student
    {
        if ($applicant->status === 'accepted' && $applicant->student) {
            return $applicant->student;
        }
        if ($applicant->status !== 'admitted') {
            throw new RuntimeException('Only admitted applicants can accept an offer.');
        }
        if ($this->acceptanceOutstanding($applicant)) {
            throw new RuntimeException('Pay the acceptance fee first.');
        }

        $student = DB::transaction(function () use ($applicant) {
            /** @var Programme $programme */
            $programme = Programme::with('department')->findOrFail($applicant->admitted_programme_id);
            $entryLevel = $programme->entryLevel($applicant->entry_mode);

            $student = new Student([
                // The application number stands in until school fees are paid; then the real matric number is issued.
                'matric_no' => $applicant->application_no,
                'applicant_id' => $applicant->id,
                'surname' => $applicant->surname,
                'first_name' => $applicant->first_name,
                'other_names' => $applicant->other_names,
                'gender' => $applicant->gender,
                'date_of_birth' => $applicant->date_of_birth,
                'nationality' => $applicant->nationality,
                'country_of_residence' => $applicant->country_of_residence,
                'email' => $applicant->email,
                'phone' => $applicant->phone,
                'programme_id' => $programme->id,
                'entry_session_id' => $applicant->session_id,
                'entry_level' => $entryLevel,
                'current_level' => $entryLevel,
                'entry_mode' => $applicant->entry_mode,
                'state_id' => $applicant->state_id,
                'lga_id' => $applicant->lga_id,
                'residency' => match (true) {
                    ! $applicant->isNigerian() => 'foreign',
                    $applicant->state?->name === 'Kaduna' => 'indigene',
                    default => 'non_indigene',
                },
                'photo_path' => $applicant->photo_path,
            ]);
            // Copy the already-hashed password as-is.
            $student->setRawAttributes(array_merge($student->getAttributes(), ['password' => $applicant->getAuthPassword()]));
            $student->save();

            StudentProfile::create([
                'student_id' => $student->id, 'contact_address' => $applicant->address,
                'nok_name' => $applicant->nok_name, 'nok_relationship' => $applicant->nok_relationship,
                'nok_phone' => $applicant->nok_phone, 'nok_address' => $applicant->nok_address,
            ]);

            $applicant->update(['status' => 'accepted', 'accepted_at' => now()]);
            AuditLog::record('admission.accepted', $student, ['provisional_id' => $student->matric_no]);

            return $student;
        });

        app(Notifier::class)->offerAccepted($student->load('programme'));

        return $student;
    }

    /** True while an acceptance fee is set for this applicant and not yet paid. No fee rule means nothing is due. */
    public function acceptanceOutstanding(Applicant $applicant): bool
    {
        if ($applicant->hasPaid('acceptance')) {
            return false;
        }

        return app(FeeResolver::class)->forApplicant($applicant, 'acceptance')->sum('amount') > 0;
    }
}
