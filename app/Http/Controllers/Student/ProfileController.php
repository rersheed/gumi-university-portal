<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $student = $request->user('student')->load(['programme.department.faculty', 'profile', 'state', 'lga', 'entrySession', 'schools']);

        return Inertia::render('Student/Profile', [
            // Core record fields are read-only for students; the Registry changes them.
            'record' => [
                'matric_no' => $student->matric_no,
                'name' => $student->full_name,
                'gender' => $student->gender,
                'date_of_birth' => $student->date_of_birth?->format('j M Y'),
                'programme' => $student->programme->display_name,
                'department' => $student->programme->department->name,
                'faculty' => $student->programme->department->faculty->name,
                'level' => $student->current_level,
                'entry' => $student->entrySession?->name.' ('.$student->entry_mode.')',
                'origin' => trim(($student->lga?->name ? $student->lga->name.', ' : '').($student->state?->name ?? '')),
                'photo_url' => $student->photo_path ? route('files.show', ['student-photo', $student->id]) : null,
                'signature_url' => $student->signature_path ? route('files.show', ['student-signature', $student->id]) : null,
            ],
            'schools' => $student->schools->map->only(['id', 'name', 'qualification', 'from_year', 'to_year']),
            'contact' => [
                'email' => $student->email,
                'phone' => $student->phone,
                ...($student->profile?->only([
                    'religion', 'marital_status', 'contact_address', 'permanent_address',
                    'nok_name', 'nok_relationship', 'nok_phone', 'nok_address',
                    'sponsor_name', 'sponsor_relationship', 'sponsor_phone',
                ]) ?? []),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $student = $request->user('student');

        $data = $request->validate([
            'email' => ['required', 'email', 'max:191', Rule::unique('students', 'email')->ignore($student->id)],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
            'religion' => ['nullable', 'string', 'max:30'],
            'marital_status' => ['nullable', Rule::in(['single', 'married', 'other'])],
            'contact_address' => ['required', 'string', 'max:255'],
            'permanent_address' => ['nullable', 'string', 'max:255'],
            'nok_name' => ['required', 'string', 'max:120'],
            'nok_relationship' => ['required', 'string', 'max:40'],
            'nok_phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
            'nok_address' => ['nullable', 'string', 'max:255'],
            'sponsor_name' => ['nullable', 'string', 'max:120'],
            'sponsor_relationship' => ['nullable', 'string', 'max:40'],
            'sponsor_phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
        ], [], ['nok_name' => 'next of kin name', 'nok_phone' => 'next of kin phone', 'nok_relationship' => 'relationship']);

        $student->update(['email' => strtolower($data['email']), 'phone' => $data['phone']]);
        $student->profile()->updateOrCreate(['student_id' => $student->id], collect($data)->except(['email', 'phone'])->all());

        return back()->with('success', 'Profile updated.');
    }

    public function photo(Request $request): RedirectResponse
    {
        $student = $request->user('student');
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024']]);

        if ($student->photo_path && ! str_starts_with($student->photo_path, 'applicants/')) {
            Storage::disk('local')->delete($student->photo_path);
        }
        $student->update(['photo_path' => $this->storePrivate($request->file('photo'), "students/{$student->id}")]);

        return back()->with('success', 'Photo updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $student = $request->user('student');

        $data = $request->validate([
            'current_password' => ['required', 'current_password:student'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $student->update(['password' => $data['password']]);

        return back()->with('success', 'Password changed.');
    }

    public function signature(Request $request): RedirectResponse
    {
        $student = $request->user('student');
        $request->validate(['signature' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:512']], ['signature.max' => 'The signature image must be 500 KB or smaller.']);

        if ($student->signature_path) {
            Storage::disk('local')->delete($student->signature_path);
        }
        $student->update(['signature_path' => $this->storePrivate($request->file('signature'), "students/{$student->id}")]);

        return back()->with('success', 'Signature uploaded.');
    }

    public function addSchool(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'qualification' => ['nullable', 'string', 'max:80'],
            'from_year' => ['nullable', 'integer', 'between:1960,'.now()->year],
            'to_year' => ['nullable', 'integer', 'between:1960,'.now()->year, 'gte:from_year'],
        ], [], ['name' => 'school name']);

        $request->user('student')->schools()->create($data);

        return back()->with('success', 'School added.');
    }

    public function removeSchool(Request $request, \App\Models\StudentSchool $school): RedirectResponse
    {
        abort_unless((int) $school->student_id === (int) $request->user('student')->id, 403);
        $school->delete();

        return back()->with('success', 'School removed.');
    }
}
