<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\Programme;
use App\Services\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Staff portal > Public website: what the public admissions pages show. Fees are not edited here;
 * they come from Fee rules (Bursary).
 */
class WebsiteController extends Controller
{
    private const PUBLIC_FIELDS = ['summary', 'utme_cutoff', 'entry_modes', 'utme_subjects', 'olevel_requirements', 'de_requirements', 'study_topics', 'show_publicly'];

    // ---- Programme pages ----

    public function programmes(): Response
    {
        return Inertia::render('Staff/Website/Programmes', [
            'programmes' => Programme::query()->with('department:id,name,public_email')->orderBy('name')->get()->map(fn (Programme $p) => [
                ...$p->only(['id', 'slug', 'name', 'award', 'display_name', 'is_active', 'level_type', ...self::PUBLIC_FIELDS]),
                'entry_modes' => $p->entry_modes ?? [],
                'study_topics' => $p->study_topics ?? [],
                'department' => $p->department?->name,
                'department_email' => $p->department?->public_email,
                'url' => route('public.programmes.show', $p->slug),
            ]),
            'modes' => ['UTME' => 'UTME', 'DE' => 'Direct Entry', 'PG' => 'Postgraduate', 'DIPLOMA' => 'Diploma'],
        ]);
    }

    public function updateProgramme(Request $request, Programme $programme): RedirectResponse
    {
        $data = $request->validate([
            'summary' => ['nullable', 'string', 'max:1000'],
            'utme_cutoff' => ['nullable', 'integer', 'between:100,400'],
            'entry_modes' => ['nullable', 'array'],
            'entry_modes.*' => [Rule::in(['UTME', 'DE', 'PG', 'DIPLOMA'])],
            'utme_subjects' => ['nullable', 'string', 'max:1000'],
            'olevel_requirements' => ['nullable', 'string', 'max:2000'],
            'de_requirements' => ['nullable', 'string', 'max:2000'],
            'study_topics' => ['nullable', 'array', 'max:20'],
            'study_topics.*' => ['nullable', 'string', 'max:60'],
            'show_publicly' => ['required', 'boolean'],
        ]);
        $data['entry_modes'] = array_values(array_unique($data['entry_modes'] ?? [])) ?: null;
        $data['study_topics'] = array_values(array_filter(array_map(fn ($t) => trim((string) $t), $data['study_topics'] ?? []))) ?: null;

        $before = $programme->only(self::PUBLIC_FIELDS);
        $programme->update($data);
        AuditLog::record('website.programme_updated', $programme, ['before' => $before, 'after' => $programme->only(self::PUBLIC_FIELDS)]);

        return back()->with('success', "Public page for {$programme->display_name} saved.");
    }

    // ---- Settings ----

    public function settings(SiteSettings $settings): Response
    {
        return Inertia::render('Staff/Website/Settings', [
            'values' => $settings->all(),
            'fields' => collect(SiteSettings::KEYS)->map(fn ($f, $key) => ['key' => $key, 'label' => $f[0], 'type' => $f[1], 'hint' => $f[2]])->values(),
        ]);
    }

    public function updateSettings(Request $request, SiteSettings $settings): RedirectResponse
    {
        $rules = collect(SiteSettings::KEYS)->map(fn ($f) => match ($f[1]) {
            'email' => ['nullable', 'email', 'max:191'],
            'url' => ['nullable', 'url', 'max:500'],
            'number' => ['nullable', 'integer', 'between:100,400'],
            'tel' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+ ()\-]+$/'],
            default => ['nullable', 'string', 'max:255'],
        })->all();
        $data = $request->validate($rules, ['*.regex' => 'Use digits, spaces, + ( ) and - only.']);

        $before = $settings->all();
        $settings->put($data);
        AuditLog::record('website.settings_updated', null, ['before' => $before, 'after' => $settings->all()]);

        return back()->with('success', 'Website settings saved. The public pages show the new details now.');
    }

    // ---- Common questions ----

    public function faqs(): Response
    {
        return Inertia::render('Staff/Website/Faqs', [
            'faqs' => Faq::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $data = $this->faqData($request);
        Faq::create([...$data, 'sort_order' => (int) Faq::max('sort_order') + 1]);

        return back()->with('success', 'Question added.');
    }

    public function updateFaq(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->faqData($request));

        return back()->with('success', 'Question saved.');
    }

    public function destroyFaq(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('success', 'Question removed.');
    }

    /** Moves a question one place up or down. */
    public function moveFaq(Request $request, Faq $faq): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];
        $ordered = Faq::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $ordered->search(fn ($f) => $f->id === $faq->id);
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swap >= 0 && $swap < $ordered->count()) {
            $items = $ordered->all();
            [$items[$index], $items[$swap]] = [$items[$swap], $items[$index]];
            foreach ($items as $i => $item) {
                $item->update(['sort_order' => $i + 1]);
            }
        }

        return back();
    }

    private function faqData(Request $request): array
    {
        return $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:3000'],
            'is_published' => ['required', 'boolean'],
        ]);
    }

    // ---- Enquiries ----

    public function enquiries(Request $request): Response
    {
        $status = $request->query('status', 'new');

        return Inertia::render('Staff/Website/Enquiries', [
            'enquiries' => Enquiry::query()->with('handler:id,title,surname,first_name')
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->latest()->paginate(25)->withQueryString()
                ->through(fn (Enquiry $e) => [
                    ...$e->only(['id', 'name', 'email', 'jamb_reg_no', 'topic', 'message', 'status']),
                    'topic_label' => Enquiry::TOPICS[$e->topic] ?? $e->topic,
                    'received' => $e->created_at->format('j M Y, g:i a'),
                    'handled' => $e->handler ? trim($e->handler->title.' '.$e->handler->full_name).', '.$e->handled_at?->format('j M Y') : null,
                ]),
            'counts' => Enquiry::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'status' => $status,
            'statuses' => Enquiry::STATUSES,
        ]);
    }

    public function updateEnquiry(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))]]);
        $enquiry->update([
            'status' => $data['status'],
            'handled_by' => $data['status'] === 'new' ? null : $request->user('staff')->id,
            'handled_at' => $data['status'] === 'new' ? null : now(),
        ]);

        return back()->with('success', 'Enquiry marked '.strtolower(Enquiry::STATUSES[$data['status']]).'.');
    }
}
