<?php

namespace App\Models\Concerns;

use App\Models\Staff;
use App\Notifications\PortalPasswordReset;

/** Password reset emails that link back to the person's own portal (/student/... or /staff/...). */
trait SendsPortalPasswordReset
{
    public function sendPasswordResetNotification($token): void
    {
        $portal = $this instanceof Staff ? 'staff' : 'student';
        $broker = $portal === 'staff' ? 'staff' : 'students';
        $url = url("/{$portal}/reset-password/{$token}?".http_build_query(['email' => $this->getEmailForPasswordReset()]));

        $this->notify(new PortalPasswordReset($url, $portal === 'staff' ? 'staff portal' : 'student portal', (int) config("auth.passwords.{$broker}.expire", 60)));
    }
}
