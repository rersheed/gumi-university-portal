<?php

namespace App\Services;

/**
 * Tamper-proof codes for printed documents.
 *
 * A code is "<payload>.<signature>", where the payload names the document (e.g. receipt:SAGU2610…)
 * and the signature is an HMAC with the app key. Anyone can scan the QR and open /verify/<code>;
 * only the server can produce a valid signature, so a forged or edited document shows "Not recognised".
 */
class DocumentVerifier
{
    public const TYPES = [
        'receipt' => 'Payment receipt',
        'exam_card' => 'Examination card',
        'course_form' => 'Course registration form',
        'application' => 'Application form',
        'acknowledgement' => 'Application acknowledgement slip',
        'admission_letter' => 'Admission letter',
        'statement' => 'Statement of result',
        'transcript' => 'Academic transcript',
        'schedule' => 'Examination timetable',
        'student_form' => 'Student form',
    ];

    public static function code(string $type, string|int $ref): string
    {
        $payload = $type.':'.$ref;

        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=').'.'.self::sign($payload);
    }

    public static function url(string $type, string|int $ref): string
    {
        return route('verify', self::code($type, $ref));
    }

    /** @return array{0: string, 1: string}|null [type, ref] when the code is genuine */
    public static function decode(string $code): ?array
    {
        if (! str_contains($code, '.')) {
            return null;
        }
        [$encoded, $signature] = explode('.', $code, 2);
        $payload = base64_decode(strtr($encoded, '-_', '+/'), true);

        if ($payload === false || ! str_contains($payload, ':') || ! hash_equals(self::sign($payload), $signature)) {
            return null;
        }
        [$type, $ref] = explode(':', $payload, 2);

        return array_key_exists($type, self::TYPES) ? [$type, $ref] : null;
    }

    private static function sign(string $payload): string
    {
        return substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 20);
    }
}
