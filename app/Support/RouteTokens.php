<?php

namespace App\Support;

use App\Models\AcademicSession;
use App\Models\Applicant;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Programme;
use App\Models\ScoreSheet;
use App\Models\State;
use App\Models\Student;
use Illuminate\Support\Str;

/** Public pieces of a URL: codes and names, never a database id. */
class RouteTokens
{
    public static function slash(string $value): string
    {
        return str_replace('/', '-', $value);
    }

    public static function sessionKey(?AcademicSession $session): ?string
    {
        return $session ? self::slash($session->name) : null;
    }

    public static function findSession(string $value): AcademicSession
    {
        if (ctype_digit($value)) {
            return AcademicSession::query()->findOrFail($value);
        }

        return AcademicSession::query()->where('name', str_replace('-', '/', $value))->firstOrFail();
    }

    public static function findProgramme(string $value): Programme
    {
        $query = Programme::query();

        return ctype_digit($value) ? $query->findOrFail($value) : $query->where('code', $value)->firstOrFail();
    }

    public static function programmeId(string $value): int
    {
        return (int) self::findProgramme($value)->id;
    }

    public static function courseId(string $value): int
    {
        if (ctype_digit($value)) {
            return (int) $value;
        }

        return (int) Course::query()->where('code', $value)->firstOrFail()->id;
    }

    public static function facultyId(string $value): int
    {
        if (ctype_digit($value)) {
            return (int) $value;
        }

        return (int) Faculty::query()->where('code', $value)->firstOrFail()->id;
    }

    public static function departmentId(string $value): int
    {
        if (ctype_digit($value)) {
            return (int) $value;
        }

        return (int) Department::query()->where('code', $value)->firstOrFail()->id;
    }

    public static function stateId(string $value): int
    {
        if (ctype_digit($value)) {
            return (int) $value;
        }

        $id = State::query()->pluck('name', 'id')->search(fn (string $name) => Str::slug($name) === $value);
        abort_if($id === false, 404);

        return (int) $id;
    }

    /** When a query value is a numeric id, the public token to replace it with. */
    public static function prettyQuery(string $kind, string $value): ?string
    {
        if (! ctype_digit($value)) {
            return null;
        }

        return match ($kind) {
            'session' => self::sessionKey(AcademicSession::query()->find($value)),
            'programme' => Programme::query()->find($value)?->code,
            'course' => Course::query()->find($value)?->code,
            'faculty' => Faculty::query()->find($value)?->code,
            'department' => Department::query()->find($value)?->code,
            'state' => ($state = State::query()->find($value)) ? Str::slug($state->name) : null,
            default => null,
        };
    }

    public static function prettyPath(string $name, mixed $model): ?string
    {
        return match ($name) {
            'student' => $model instanceof Student ? self::slash($model->matric_no) : null,
            'applicant' => $model instanceof Applicant ? self::slash($model->application_no) : null,
            'course' => $model instanceof Course ? $model->code : null,
            'sheet' => $model instanceof ScoreSheet ? ($model->relationLoaded('course') ? $model->course->code : $model->course()->value('code')) : null,
            default => null,
        };
    }
}
