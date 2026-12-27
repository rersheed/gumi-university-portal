<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** ICT keeps the portal's text pages and the academic calendar up to date. */
class ContentController extends Controller
{
    public function pages(): Response
    {
        $pages = Page::query()->with('updatedBy:id,staff_no')->get()->keyBy('slug');

        return Inertia::render('Staff/Pages', [
            'pages' => collect(Page::SLUGS)->map(fn ($title, $slug) => [
                'slug' => $slug,
                'title' => $pages[$slug]->title ?? $title,
                'body' => $pages[$slug]->body ?? '',
                'updated' => isset($pages[$slug]) ? $pages[$slug]->updated_at?->format('j M Y').($pages[$slug]->updatedBy ? ' by '.$pages[$slug]->updatedBy->staff_no : '') : null,
            ])->values(),
        ]);
    }

    public function updatePage(Request $request, string $slug): RedirectResponse
    {
        abort_unless(array_key_exists($slug, Page::SLUGS), 404);
        $data = $request->validate(['title' => ['required', 'string', 'max:150'], 'body' => ['required', 'string', 'max:50000']]);

        Page::updateOrCreate(['slug' => $slug], [...$data, 'updated_by' => $request->user('staff')->id]);
        AuditLog::record('content.page_updated', null, ['slug' => $slug]);

        return back()->with('success', 'Page saved. Students see the change immediately.');
    }

    public function calendar(Request $request): Response
    {
        $sessionValue = $request->query('session');
        $session = $sessionValue === null || $sessionValue === ''
            ? $this->currentSession()
            : \App\Support\RouteTokens::findSession((string) $sessionValue);

        return Inertia::render('Staff/Calendar', [
            'session' => $session->only(['id', 'name']),
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(['id', 'name']),
            'events' => CalendarEvent::query()->where('session_id', $session->id)->orderBy('starts_on')->get(),
            'categories' => CalendarEvent::CATEGORIES,
        ]);
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        CalendarEvent::create($this->validateEvent($request));

        return back()->with('success', 'Calendar entry added.');
    }

    public function updateEvent(Request $request, CalendarEvent $event): RedirectResponse
    {
        $event->update($this->validateEvent($request));

        return back()->with('success', 'Calendar entry updated.');
    }

    public function destroyEvent(CalendarEvent $event): RedirectResponse
    {
        $event->delete();

        return back()->with('success', 'Calendar entry removed.');
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'session_id' => ['required', 'exists:academic_sessions,id'],
            'title' => ['required', 'string', 'max:150'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'category' => ['required', Rule::in(array_keys(CalendarEvent::CATEGORIES))],
        ]);
    }
}
