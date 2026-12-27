<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffPublication;
use App\Models\StaffQualification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $staff = $request->user('staff')->load(['department.faculty', 'faculty', 'qualifications', 'publications']);

        return Inertia::render('Staff/Profile', [
            'record' => [
                'staff_no' => $staff->staff_no,
                'name' => trim($staff->title.' '.$staff->full_name),
                'rank' => $staff->rank,
                'cadre' => $staff->cadre === 'academic' ? 'Academic' : 'Non-academic',
                'unit' => $staff->department?->name ?? $staff->faculty?->name ?? 'University',
                'first_appointed_on' => $staff->first_appointed_on?->format('j M Y'),
                'roles' => collect($staff->roles ?? [])->map(fn ($r) => config("university.roles.{$r}", $r))->values(),
                'photo_url' => $staff->photo_path ? route('files.show', ['staff-photo', $staff->id]) : null,
            ],
            'contact' => $staff->only(['title', 'email', 'phone', 'gender']) + ['date_of_birth' => $staff->date_of_birth?->toDateString()],
            'qualifications' => $staff->qualifications,
            'publications' => $staff->publications,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $staff = $request->user('staff');

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:191', Rule::unique('staff', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date', 'before:-18 years'],
        ]);

        $staff->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:staff'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $request->user('staff')->update(['password' => $data['password']]);

        return back()->with('success', 'Password changed.');
    }

    public function photo(Request $request): RedirectResponse
    {
        $staff = $request->user('staff');
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024']]);

        if ($staff->photo_path) {
            Storage::disk('local')->delete($staff->photo_path);
        }
        $staff->update(['photo_path' => $this->storePrivate($request->file('photo'), "staff/{$staff->id}")]);

        return back()->with('success', 'Photo updated.');
    }

    public function addQualification(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'qualification' => ['required', 'string', 'max:60'],
            'course' => ['nullable', 'string', 'max:150'],
            'institution' => ['required', 'string', 'max:150'],
            'year_obtained' => ['nullable', 'integer', 'between:1950,'.now()->year],
            'grade' => ['nullable', 'string', 'max:60'],
        ]);

        $request->user('staff')->qualifications()->create($data);

        return back()->with('success', 'Qualification added.');
    }

    public function removeQualification(Request $request, StaffQualification $qualification): RedirectResponse
    {
        abort_unless((int) $qualification->staff_id === (int) $request->user('staff')->id, 403);
        $qualification->delete();

        return back()->with('success', 'Qualification removed.');
    }

    public function addPublication(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['journal', 'conference', 'book', 'chapter'])],
            'title' => ['required', 'string', 'max:255'],
            'authors' => ['nullable', 'string', 'max:255'],
            'venue' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'between:1950,'.now()->year],
            'url' => ['nullable', 'url', 'max:255'],
        ]);

        $request->user('staff')->publications()->create($data);

        return back()->with('success', 'Publication added.');
    }

    public function removePublication(Request $request, StaffPublication $publication): RedirectResponse
    {
        abort_unless((int) $publication->staff_id === (int) $request->user('staff')->id, 403);
        $publication->delete();

        return back()->with('success', 'Publication removed.');
    }
}
