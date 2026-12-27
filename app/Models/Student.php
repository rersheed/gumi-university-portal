<?php

namespace App\Models;

use App\Models\Concerns\HasPersonName;
use App\Models\Concerns\SendsPortalPasswordReset;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Student extends Authenticatable
{
    use HasPersonName, Notifiable, SendsPortalPasswordReset;

    protected $attributes = ['status' => 'active', 'residency' => 'indigene', 'entry_mode' => 'UTME', 'entry_level' => 100, 'current_level' => 100];

    protected $fillable = [
        'matric_no', 'applicant_id', 'surname', 'first_name', 'other_names', 'gender',
        'date_of_birth', 'nationality', 'country_of_residence', 'email', 'phone', 'password', 'programme_id', 'entry_session_id',
        'entry_level', 'current_level', 'entry_mode', 'state_id', 'lga_id', 'residency',
        'status', 'photo_path', 'signature_path', 'legacy_ref', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $appends = ['full_name', 'initials'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'date_of_birth' => 'date:Y-m-d',
            'last_login_at' => 'datetime',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function entrySession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'entry_session_id');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function sessionRegistrations(): HasMany
    {
        return $this->hasMany(SessionRegistration::class);
    }

    public function courseRegistrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function semesterResults(): HasMany
    {
        return $this->hasMany(SemesterResult::class);
    }

    public function invoices(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'payable');
    }

    public function isNewIn(AcademicSession $session): bool
    {
        return $this->entry_session_id === $session->id;
    }

    public function schoolFeesInvoice(AcademicSession $session): ?Invoice
    {
        return $this->invoices()
            ->where('session_id', $session->id)
            ->where('purpose', 'school_fees')
            ->whereIn('status', ['pending', 'part_paid', 'paid'])
            ->latest('id')
            ->first();
    }

    /**
     * 'full' when the session's school fees are paid; 'first' when a part payment covers the
     * first semester (PG semester fees); 'none' otherwise.
     */
    public function feeClearance(AcademicSession $session): string
    {
        $invoice = $this->schoolFeesInvoice($session);

        if (! $invoice || $invoice->amount_paid <= 0) {
            return 'none';
        }
        if ($invoice->status === 'paid') {
            return 'full';
        }

        return $invoice->amount_paid + 0.001 >= \App\Services\InvoiceService::installmentAmount($invoice, 1) ? 'first' : 'none';
    }

    /** True when fees allow the given semester (or, with no semester, when the whole session is paid). */
    public function hasPaidFeesFor(AcademicSession $session, ?int $semester = null): bool
    {
        $clearance = $this->feeClearance($session);

        return $clearance === 'full' || ($clearance === 'first' && $semester === 1);
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(StudentOverride::class);
    }

    public function hasOverride(AcademicSession $session, string $type): bool
    {
        return $this->overrides()
            ->where('session_id', $session->id)
            ->where('type', $type)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    public function schools(): HasMany
    {
        return $this->hasMany(StudentSchool::class)->orderBy('from_year');
    }

    public function deferments(): HasMany
    {
        return $this->hasMany(Deferment::class)->latest();
    }

    public function disciplinaryActions(): HasMany
    {
        return $this->hasMany(DisciplinaryAction::class)->latest('starts_on');
    }

    public function hostelAllocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class);
    }

    public function latestStanding(): ?SemesterResult
    {
        return $this->semesterResults()
            ->join('academic_sessions', 'academic_sessions.id', '=', 'semester_results.session_id')
            ->orderByDesc('academic_sessions.name')
            ->orderByDesc('semester_results.semester')
            ->select('semester_results.*')
            ->first();
    }

    /** Students admitted online use their application number (APP/...) until school fees are paid. */
    public function hasMatricNumber(): bool
    {
        return filled($this->matric_no) && ! str_starts_with($this->matric_no, 'APP/');
    }

    public function getRouteKey(): mixed
    {
        return str_replace('/', '-', $this->matric_no);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if (ctype_digit((string) $value)) {
            return $this->whereKey($value)->first();
        }

        return $this->where('matric_no', str_replace('-', '/', (string) $value))->first();
    }
}
