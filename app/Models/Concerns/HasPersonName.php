<?php

namespace App\Models\Concerns;

trait HasPersonName
{
    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([
            mb_strtoupper($this->surname),
            $this->first_name,
            $this->other_names,
        ])));
    }

    public function getInitialsAttribute(): string
    {
        return mb_strtoupper(mb_substr((string) $this->first_name, 0, 1).mb_substr((string) $this->surname, 0, 1));
    }
}
