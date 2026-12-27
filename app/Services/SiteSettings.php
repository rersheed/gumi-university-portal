<?php

namespace App\Services;

use App\Models\PortalSetting;

/**
 * Contact details and office information shown on the public pages, edited by ICT under
 * Staff portal > Public website > Website settings. Stored in portal_settings; anything not set is null
 * and the pages hide it. No phone number or email is ever invented.
 */
class SiteSettings
{
    /** Editable keys: label, input type and a hint for the settings screen. */
    public const KEYS = [
        'admissions_phone' => ['Admissions office phone', 'tel', null],
        'admissions_email' => ['Admissions office email', 'email', 'New enquiries from the Contact page are sent here.'],
        'bursary_phone' => ['Bursary phone', 'tel', null],
        'bursary_email' => ['Bursary email', 'email', null],
        'ict_phone' => ['Portal help desk phone', 'tel', null],
        'ict_whatsapp' => ['Portal help desk WhatsApp number', 'tel', 'International format, e.g. 2348031234567'],
        'ict_email' => ['Portal help desk email', 'email', null],
        'address' => ['Address', 'text', null],
        'office_hours' => ['Office hours', 'text', 'e.g. Monday to Friday, 8 am to 4 pm'],
        'map_url' => ['Map link', 'url', 'A Google Maps (or similar) link to the campus'],
        'min_utme_score' => ['Minimum UTME score', 'number', 'Used by the score checker when a programme has no cut-off of its own'],
    ];

    public function get(string $key): mixed
    {
        abort_unless(array_key_exists($key, self::KEYS), 500, "Unknown site setting {$key}");
        $value = PortalSetting::get("site.{$key}");

        if ($key === 'min_utme_score') {
            return filled($value) ? (int) $value : null;
        }

        return filled($value) ? (string) $value : null;
    }

    /** @return array<string, mixed> every key, null where not set */
    public function all(): array
    {
        return collect(array_keys(self::KEYS))->mapWithKeys(fn ($k) => [$k => $this->get($k)])->all();
    }

    public function put(array $values): void
    {
        foreach (array_intersect_key($values, self::KEYS) as $key => $value) {
            PortalSetting::put("site.{$key}", filled($value) ? $value : null);
        }
    }
}
