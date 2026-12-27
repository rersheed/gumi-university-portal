<?php

namespace App\Support;

use App\Models\Staff;

/** Rules for who may hand out which roles. */
class RoleGuard
{
    public const PRIVILEGED = ['super_admin', 'admin'];

    /**
     * Strips privileged roles the actor is not allowed to change, keeping whatever the member already had.
     */
    public static function filter(Staff $actor, ?Staff $member, array $requested): array
    {
        $requested = array_values(array_intersect(array_unique($requested), array_keys(config('university.roles'))));

        if (! $actor->isSuperAdmin()) {
            $requested = array_diff($requested, self::PRIVILEGED);
            $kept = array_intersect($member?->roles ?? [], self::PRIVILEGED);
            $requested = array_merge($requested, $kept);
        }

        return array_values(array_unique($requested));
    }
}
