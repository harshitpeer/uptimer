<?php

namespace App\Services;

use DateTimeZone;

/**
 * Browsers still report some timezones by an older name. Not every server
 * knows those names, so they are swapped for the current one before use.
 */
class Timezones
{
    /** @var array<string, string> */
    private const array RENAMED = [
        'Africa/Asmera' => 'Africa/Asmara',
        'America/Buenos_Aires' => 'America/Argentina/Buenos_Aires',
        'America/Catamarca' => 'America/Argentina/Catamarca',
        'America/Coral_Harbour' => 'America/Atikokan',
        'America/Cordoba' => 'America/Argentina/Cordoba',
        'America/Godthab' => 'America/Nuuk',
        'America/Indianapolis' => 'America/Indiana/Indianapolis',
        'America/Jujuy' => 'America/Argentina/Jujuy',
        'America/Louisville' => 'America/Kentucky/Louisville',
        'America/Mendoza' => 'America/Argentina/Mendoza',
        'Asia/Calcutta' => 'Asia/Kolkata',
        'Asia/Katmandu' => 'Asia/Kathmandu',
        'Asia/Rangoon' => 'Asia/Yangon',
        'Asia/Saigon' => 'Asia/Ho_Chi_Minh',
        'Atlantic/Faeroe' => 'Atlantic/Faroe',
        'Europe/Kiev' => 'Europe/Kyiv',
        'Pacific/Enderbury' => 'Pacific/Kanton',
        'Pacific/Ponape' => 'Pacific/Pohnpei',
        'Pacific/Truk' => 'Pacific/Chuuk',
    ];

    /**
     * The current name for a timezone, or null if this server doesn't know it.
     */
    public static function current(mixed $timezone): ?string
    {
        if (! is_string($timezone)) {
            return null;
        }

        $known = DateTimeZone::listIdentifiers();

        if (in_array($timezone, $known, true)) {
            return $timezone;
        }

        $renamed = self::RENAMED[$timezone] ?? null;

        return in_array($renamed, $known, true) ? $renamed : null;
    }
}
