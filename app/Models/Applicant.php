<?php

namespace App\Models;

use App\Models\Concerns\HasPersonName;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Applicant extends Authenticatable
{
    use HasPersonName, Notifiable;

    /** Documents an application needs before it can be submitted, by entry mode. */
    public const REQUIRED_DOCUMENTS = [
        'UTME' => ['olevel' => "O'level result", 'jamb_result' => 'JAMB result slip', 'lga_certificate' => 'Certificate of LGA identification'],
        'DE' => ['olevel' => "O'level result", 'diploma' => 'Diploma / A-level certificate', 'lga_certificate' => 'Certificate of LGA identification'],
        'PG' => ['olevel' => "O'level result or equivalent", 'degree' => 'Degree certificate or equivalent', 'transcript' => 'Degree transcript'],
        'DIPLOMA' => ['olevel' => "O'level result", 'lga_certificate' => 'Certificate of LGA identification'],
        'CCE' => ['olevel' => "O'level result", 'lga_certificate' => 'Certificate of LGA identification'],
        'REMEDIAL' => ['olevel' => "O'level result"],
    ];

    /** Documents an applicant may add but does not need for submission, by entry mode. */
    public const OPTIONAL_DOCUMENTS = [
        'PG' => [
            'pgd_certificate' => 'PGD certificate (if any)',
            'other_1' => 'Other supporting document 1',
            'other_2' => 'Other supporting document 2',
            'other_3' => 'Other supporting document 3',
        ],
    ];

    protected $attributes = ['status' => 'draft', 'entry_mode' => 'UTME'];

    protected $fillable = [
        'application_no', 'session_id', 'admission_school_id', 'entry_mode', 'jamb_no', 'surname', 'first_name',
        'other_names', 'email', 'phone', 'password', 'gender', 'date_of_birth', 'nationality', 'country_of_residence', 'state_id',
        'lga_id', 'address', 'nok_name', 'nok_relationship', 'nok_phone', 'nok_address', 'guardian_name', 'guardian_relationship', 'guardian_occupation', 'guardian_phone', 'guardian_email', 'guardian_address', 'programme_id', 'jamb_score', 'putme_score', 'aggregate',
        'photo_path', 'status', 'submitted_at', 'admitted_programme_id', 'admitted_at', 'accepted_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $appends = ['full_name', 'initials'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'date_of_birth' => 'date:Y-m-d',
            'submitted_at' => 'datetime',
            'admitted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'putme_score' => 'float',
            'aggregate' => 'float',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(AdmissionSchool::class, 'admission_school_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function admittedProgramme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'admitted_programme_id');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function lga(): BelongsTo
    {
        return $this->belongsTo(Lga::class);
    }

    public function olevels(): HasMany
    {
        return $this->hasMany(ApplicantOlevel::class)->orderBy('sitting')->orderBy('subject');
    }

    public function alevels(): HasMany
    {
        return $this->hasMany(ApplicantAlevel::class)->orderBy('sitting')->orderBy('subject');
    }

    public function referees(): HasMany
    {
        return $this->hasMany(ApplicantReferee::class)->orderBy('position');
    }

    /** Referees, A-level results and proposal as configured for this applicant's level. */
    public function sections(): array
    {
        return ApplicationSection::for($this->entry_mode);
    }

    public function sectionMode(string $section): string
    {
        return $this->sections()[$section]['mode'] ?? 'off';
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ScreeningReview::class)->latest();
    }

    public function invoices(): MorphMany
    {
        return $this->morphMany(Invoice::class, 'payable');
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function hasPaid(string $purpose): bool
    {
        return $this->invoices()->where('purpose', $purpose)->where('status', 'paid')->exists();
    }

    public const PROPOSAL_LABEL = 'Thesis / research proposal (PDF)';

    public function requiredDocuments(): array
    {
        $docs = self::REQUIRED_DOCUMENTS[$this->entry_mode] ?? self::REQUIRED_DOCUMENTS['UTME'];

        return $this->sectionMode('proposal') === 'required' ? $docs + ['proposal' => self::PROPOSAL_LABEL] : $docs;
    }

    public function optionalDocuments(): array
    {
        $docs = self::OPTIONAL_DOCUMENTS[$this->entry_mode] ?? [];

        return $this->sectionMode('proposal') === 'optional' ? ['proposal' => self::PROPOSAL_LABEL] + $docs : $docs;
    }

    /** Every document type this applicant may upload, required ones first: type => label. */
    public function documentTypes(): array
    {
        return $this->requiredDocuments() + $this->optionalDocuments();
    }

    public function isNigerian(): bool
    {
        return ($this->nationality ?? \App\Support\Countries::HOME) === \App\Support\Countries::HOME;
    }

    /**
     * What is still missing before the form can be submitted.
     * Returned as plain-language items the applicant can act on.
     */
    public function missingItems(): array
    {
        $missing = [];

        if (! $this->hasPaid('application')) {
            $missing[] = 'Pay the application fee';
        }
        $needsLga = $this->isNigerian() && $this->state_id && Lga::query()->where('state_id', $this->state_id)->exists();
        $fields = ['gender', 'date_of_birth', 'nationality', 'country_of_residence', 'address', 'nok_name', 'nok_relationship', 'nok_phone', 'nok_address', ...($this->isNigerian() ? ['state_id'] : [])];
        foreach ($fields as $field) {
            if (blank($this->{$field}) || ($needsLga && ! $this->lga_id)) {
                $missing[] = 'Complete your personal details';
                break;
            }
        }
        if (! $this->programme_id) {
            $missing[] = 'Choose a programme';
        }
        if ($this->entry_mode === 'UTME' && (! $this->jamb_no || ! $this->jamb_score)) {
            $missing[] = 'Enter your JAMB registration number and score';
        }
        if ($this->olevels()->count() < 5) {
            $missing[] = "Enter at least five O'level subjects";
        }
        if ($this->sectionMode('guardian') === 'required' && blank($this->guardian_name)) {
            $missing[] = "Add your guardian's details";
        }
        if ($this->sectionMode('alevels') === 'required' && ! $this->alevels()->exists()) {
            $missing[] = 'Enter your A-level results';
        }
        $sections = $this->sections();
        if ($sections['referees']['mode'] === 'required' && $this->referees()->count() < $sections['referees']['count']) {
            $missing[] = 'Add '.$sections['referees']['count'].' referee'.($sections['referees']['count'] > 1 ? 's' : '');
        }
        if (! $this->photo_path) {
            $missing[] = 'Upload a passport photograph';
        }
        $uploaded = $this->documents()->pluck('type')->all();
        foreach ($this->requiredDocuments() as $type => $label) {
            if (! in_array($type, $uploaded, true)) {
                $missing[] = "Upload your {$label}";
            }
        }

        return $missing;
    }

    public function getRouteKey(): mixed
    {
        return str_replace('/', '-', $this->application_no);
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if (ctype_digit((string) $value)) {
            return $this->whereKey($value)->first();
        }

        return $this->where('application_no', str_replace('-', '/', (string) $value))->first();
    }
}
