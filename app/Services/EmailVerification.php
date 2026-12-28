<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Makes members confirm their email address before they can use Uptimer, when
 * the admin has asked for that. Admins are trusted, so broken email can never
 * lock them out.
 */
class EmailVerification
{
    public function __construct(private InstanceSettings $settings) {}

    public function isRequiredFor(User $user): bool
    {
        return $this->settings->verifyEmail() && ! $user->isAdmin() && ! $user->hasVerifiedEmail();
    }

    /**
     * Whether this server sends email at all, or only writes it to the log.
     */
    public function canSend(): bool
    {
        return config('mail.default') !== 'log';
    }

    public function send(User $user): void
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages(['email' => 'The email couldn’t be sent. Try again later, or tell this server’s admin.']);
        }
    }
}
