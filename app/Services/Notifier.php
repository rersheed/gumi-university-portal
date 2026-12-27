<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\Invoice;
use App\Models\Student;
use App\Notifications\PortalNotice;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Emails applicants and students at each important step: account created, payment received,
 * application submitted, screening outcome, offer accepted and matric number issued.
 *
 * Messages go out only after the database change commits, and a mail failure is logged
 * without stopping the payment or decision that triggered it.
 */
class Notifier
{
    public function accountCreated(Applicant $applicant): void
    {
        $this->send($applicant, new PortalNotice(
            'account_created',
            'Your application account has been created',
            [
                'Thank you for starting an application to the '.config('university.institute').'. Keep your application number: you can sign in with it or with your email.',
                'Next, pay the application fee and complete your form: personal details, O\'level results, passport photograph and documents.',
                'Your name is now fixed as shown below. If it is wrong, contact the admissions office before you submit.',
            ],
            [['Application number', $applicant->application_no], ['Name', $applicant->full_name], ['Session', $applicant->session?->name]],
            'Continue your application',
            url('/apply'),
        ));
    }

    public function paymentReceived(Invoice $invoice, float $amount): void
    {
        $payer = $invoice->payable;
        if (! $payer instanceof Applicant && ! $payer instanceof Student) {
            return;
        }

        $facts = [
            ['Payment for', $invoice->purpose_label],
            ['Amount received', $this->money($amount)],
            ['Reference', $invoice->reference],
            ['Session', $invoice->session?->name],
        ];
        if ($invoice->balance > 0.001) {
            $facts[] = ['Balance outstanding', $this->money($invoice->balance)];
        }
        $facts[] = [$payer instanceof Student ? 'Matric / ID number' : 'Application number', $payer instanceof Student ? $payer->matric_no : $payer->application_no];

        $next = match (true) {
            $invoice->purpose === 'application' => 'You can now complete and submit your application form.',
            $invoice->purpose === 'acceptance' => 'You can now download your admission letter and accept the offer.',
            $invoice->purpose === 'school_fees' => 'You can now register your courses for the semester.',
            default => null,
        };

        $this->send($payer, new PortalNotice(
            'payment_received',
            'Payment received: '.$invoice->purpose_label,
            array_filter(['We have received your payment. Your receipt is available on the portal.', $next]),
            $facts,
            'View your receipt',
            route('payments.receipt', $invoice->reference),
        ));
    }

    public function applicationSubmitted(Applicant $applicant): void
    {
        $this->send($applicant, new PortalNotice(
            'application_submitted',
            'Application submitted',
            [
                'Your application has been submitted and will now be screened. You can no longer change it unless the admissions office re-opens it.',
                'We will email you when a decision is made. You can follow progress on the portal at any time.',
            ],
            [['Application number', $applicant->application_no], ['Programme', $applicant->programme?->display_name], ['Submitted', $applicant->submitted_at?->format('j M Y, g:i a')]],
            'Track your application',
            url('/apply'),
        ));
    }

    /** Only outcomes the applicant must know about or act on: an offer, a query, or no offer. */
    public function screeningDecision(Applicant $applicant, string $stage, string $decision, ?string $comment): void
    {
        $applicant->loadMissing('admittedProgramme');

        $notice = match (true) {
            $stage === 'admissions' && $decision === 'approved' => new PortalNotice(
                'admission_offered',
                'Congratulations: you have been offered admission',
                [
                    'We are pleased to offer you provisional admission to the '.config('university.institute').'.',
                    $this->acceptanceDue($applicant)
                        ? 'To take up the offer, pay the acceptance fee on the portal. Your admission letter can be downloaded once it is paid; then accept the offer.'
                        : 'Download your admission letter on the portal and accept the offer.',
                    'After accepting, pay your school fees in the Student portal to receive your matric number.',
                ],
                [['Programme', $applicant->admittedProgramme?->display_name], ['Session', $applicant->session?->name], ['Application number', $applicant->application_no]],
                'View your offer',
                url('/apply'),
            ),
            $decision === 'query' => new PortalNotice(
                'application_query',
                'Action needed on your application',
                array_filter(['The admissions office needs you to correct something on your application before screening can continue.', $comment ? "Note from the office: {$comment}" : null]),
                [['Application number', $applicant->application_no]],
                'Open your application',
                url('/apply'),
            ),
            $stage === 'admissions' && $decision === 'rejected' => new PortalNotice(
                'admission_not_offered',
                'Decision on your application',
                array_filter(['After screening, we are unable to offer you admission this session.', $comment ? "Reason: {$comment}" : null]),
                [['Application number', $applicant->application_no]],
                'View your application',
                url('/apply'),
            ),
            default => null,
        };

        if ($notice) {
            $this->send($applicant, $notice);
        }
    }

    public function offerAccepted(Student $student): void
    {
        $this->send($student, new PortalNotice(
            'offer_accepted',
            'Admission accepted: welcome',
            [
                'You have accepted your admission. Your student account is ready.',
                "Until your matric number is issued, sign in to the Student portal with {$student->matric_no} (or your email) and the password you used to apply.",
                'Pay your school fees in the Student portal. Your matric number is issued as soon as the payment is confirmed.',
            ],
            [['Sign in with', $student->matric_no], ['Programme', $student->programme?->display_name]],
            'Go to the Student portal',
            url('/student/login'),
        ));
    }

    public function matricIssued(Student $student): void
    {
        $this->send($student, new PortalNotice(
            'matric_issued',
            'Your matric number: '.$student->matric_no,
            [
                'Your school fees payment has been confirmed and your matric number has been issued. Use it to sign in from now on.',
                'Next, register your courses for the semester and complete your profile.',
            ],
            [['Matric number', $student->matric_no], ['Programme', $student->programme?->display_name]],
            'Register your courses',
            url('/student/courses'),
        ));
    }

    private function acceptanceDue(Applicant $applicant): bool
    {
        return rescue(fn () => app(AdmissionService::class)->acceptanceOutstanding($applicant), false, false);
    }

    private function money(float $amount): string
    {
        return '₦'.number_format($amount, 2);
    }

    private function send(Applicant|Student $to, PortalNotice $notice): void
    {
        if (blank($to->email)) {
            return;
        }

        // Once the change is committed, send after the response has gone to the browser,
        // so saving never waits on the mail server (PHP-FPM finishes the request first).
        DB::afterCommit(function () use ($to, $notice) {
            $sent = false; // terminating callbacks can run more than once in long-lived processes; send once
            app()->terminating(function () use ($to, $notice, &$sent) {
                if ($sent) {
                    return;
                }
                $sent = true;
                try {
                    $to->notify($notice);
                } catch (Throwable $e) {
                    report($e); // never let a mail problem undo a payment or decision
                }
            });
        });
    }
}
