<?php

namespace App\Enums;

enum AlertType: string
{
    case Down = 'down';
    case Degraded = 'degraded';
    case Reminder = 'reminder';
    case Escalation = 'escalation';
    case Recovered = 'recovered';
    case CertificateExpiring = 'certificate_expiring';
    case Test = 'test';

    /**
     * Only outages and escalations are worth a text message.
     */
    public function isUrgent(): bool
    {
        return in_array($this, [self::Down, self::Reminder, self::Escalation, self::Test], true);
    }

    public function color(): string
    {
        return match ($this) {
            self::Down, self::Reminder, self::Escalation => '#DC3C3D',
            self::Degraded, self::CertificateExpiring => '#FBB315',
            self::Recovered => '#0AAC23',
            self::Test => '#257DE0',
        };
    }
}
