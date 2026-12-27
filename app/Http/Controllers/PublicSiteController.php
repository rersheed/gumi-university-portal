<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\Page;
use App\Notifications\EnquiryReceived;
use App\Services\PublicCatalogue;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Public admissions pages: programmes, a programme's details, fees and how to apply, and contact.
 * Every figure comes from the database (fee rules, programme pages, site settings).
 */
class PublicSiteController extends Controller
{
    public function __construct(private PublicCatalogue $catalogue, private SiteSettings $settings)
    {
    }

    public function programmes(): Response
    {
        $data = $this->catalogue->data();

        return Inertia::render('Public/Programmes', [
            ...$this->common($data),
            'faculties' => $data['faculties'],
            'programmes' => collect($data['programmes'])->map(fn ($p) => collect($p)->only([
                'id', 'slug', 'name', 'award', 'display_name', 'duration_years', 'entry_modes', 'utme_cutoff', 'faculty', 'department', 'fees',
            ]))->values(),
            'minUtmeScore' => $this->settings->get('min_utme_score'),
        ]);
    }

    public function programme(string $slug): Response
    {
        $data = $this->catalogue->data();
        $programme = collect($data['programmes'])->firstWhere('slug', $slug);
        abort_unless($programme, 404);

        return Inertia::render('Public/ProgrammeShow', [
            ...$this->common($data),
            'programme' => $programme,
            'similar' => collect($data['programmes'])
                ->filter(fn ($p) => $p['faculty']['id'] === $programme['faculty']['id'] && $p['slug'] !== $slug)
                ->take(4)->map(fn ($p) => collect($p)->only(['slug', 'display_name', 'duration_years']))->values(),
        ]);
    }

    public function fees(): Response
    {
        $data = $this->catalogue->data();

        return Inertia::render('Public/FeesAndSteps', [
            ...$this->common($data),
            'faculties' => collect($data['faculties'])->map(fn ($f) => collect($f)->only(['id', 'name', 'school_fees']))->values(),
            'steps' => $this->steps($data),
            'requirements' => Page::query()->where('slug', 'admission-requirements')->value('body'),
            'checklist' => Page::query()->where('slug', 'screening-checklist')->value('body'),
            'keyDates' => $this->keyDates(),
        ]);
    }

    public function contact(): Response
    {
        return Inertia::render('Public/Contact', [
            ...$this->common($this->catalogue->data()),
            'topics' => collect(Enquiry::TOPICS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'faqs' => Faq::query()->published()->get(['id', 'question', 'answer']),
        ]);
    }

    public function storeEnquiry(Request $request): RedirectResponse
    {
        $thanks = "Thanks, we'll reply by email within two working days.";

        // Bots fill every field, including the hidden one people never see: pretend it worked and keep nothing.
        if (filled($request->input('website'))) {
            return back()->with('success', $thanks);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191'],
            'jamb_reg_no' => ['nullable', 'string', 'max:20'],
            'topic' => ['required', Rule::in(array_keys(Enquiry::TOPICS))],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ], ['message.min' => 'Tell us a little more so we can help.']);

        $enquiry = Enquiry::create([...$data, 'email' => strtolower($data['email']), 'status' => 'new']);

        // Let the admissions office know. A mail problem must never break the form, so it is sent after the reply and caught.
        if ($to = $this->settings->get('admissions_email')) {
            app()->terminating(function () use ($to, $enquiry) {
                try {
                    Notification::route('mail', $to)->notify(new EnquiryReceived($enquiry));
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }

        return back()->with('success', $thanks);
    }

    /** Props every public page uses: session, contact details and the headline application fee. */
    private function common(array $data): array
    {
        return [
            'session' => $data['session'],
            'site' => $this->settings->all(),
            'applicationFee' => $data['application_fee_uniform'],
            'applicationFeeFrom' => $data['application_fee_from'],
            'acceptanceFee' => $data['acceptance_fee_uniform'],
            'acceptanceFeeFrom' => $data['acceptance_fee_from'],
            'usesUtme' => $data['uses_utme'],
            'applyHref' => \App\Support\AdmissionsHost::url('/apply/schools'),
            'registerHref' => \App\Support\AdmissionsHost::url('/apply/register'),
            'entryModes' => $data['entry_modes'],
        ];
    }

    /** Six steps; the first follows how people apply (JAMB for UTME programmes, the programme page otherwise). */
    private function steps(array $data): array
    {
        return [
            $data['uses_utme']
                ? ['Sit the UTME', 'Choose Sheikh Abubakar Gumi University as your first choice on JAMB.']
                : ['Choose your programme', 'Check the entry requirements and fees on the programme page.'],
            ['Create your account', 'Use a phone number and an email address you check'.($data['uses_utme'] ? ', and your JAMB registration number' : '').'.'],
            ['Pay the application fee and fill the form', 'Personal details, results, passport photo and documents.'],
            ['Screening', 'Your documents and results are checked. Print your form and acknowledgement slip.'],
            ['Accept your offer', 'Download your admission letter and pay the acceptance fee.'],
            ['Pay fees and register', 'Pay school fees to receive your matric number, then register your courses.'],
        ];
    }

    private function keyDates(): array
    {
        return CalendarEvent::query()
            ->where('category', 'admissions')
            ->where(fn ($q) => $q->whereDate('starts_on', '>=', now()->toDateString())->orWhereDate('ends_on', '>=', now()->toDateString()))
            ->orderBy('starts_on')->limit(6)->get(['title', 'starts_on', 'ends_on'])
            ->map(fn ($e) => ['title' => $e->title, 'starts_on' => $e->starts_on?->format('j M Y'), 'ends_on' => $e->ends_on?->format('j M Y')])
            ->all();
    }
}
