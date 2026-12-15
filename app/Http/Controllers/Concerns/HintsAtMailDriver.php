<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\RedirectResponse;

trait HintsAtMailDriver
{
    /**
     * When MAIL_MAILER=log, Laravel does not deliver emails to inboxes (only logs them). Shown to developers only.
     */
    private function withMailDriverHint(RedirectResponse $redirect): RedirectResponse
    {
        if (app()->isLocal() && config('mail.default') === 'log') {
            $redirect->with(
                'warning',
                'Mail is set to log only (MAIL_MAILER=log): messages are written to storage/logs/laravel.log, not to your inbox. Set MAIL_MAILER=smtp and your SMTP settings in .env to receive real emails.'
            );
        }

        return $redirect;
    }
}
