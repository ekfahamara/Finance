<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Identitas aktor yang sedang login, dipakai sebagai nilai kolom
 * audit (i_user, printed_by) pada operasi bisnis. UI tidak perlu
 * memanggil auth() langsung.
 */
class Actor
{
    private const FALLBACK_USER = 'SYSTEM';

    public static function identifier(?string $fallback = null): string
    {
        return (string) (
            Auth::user()?->getAuthIdentifier()
            ?? $fallback
            ?? self::FALLBACK_USER
        );
    }
}
