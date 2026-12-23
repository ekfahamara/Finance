<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;

/**
 * Form login Filament mengirim kunci `email`; di TMGAJIADM kolomnya
 * `i_gaji_admemail`. Selebihnya sama dengan provider Eloquent bawaan.
 */
class AdminUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        if (array_key_exists('email', $credentials)) {
            $credentials[User::EMAIL] = $credentials['email'];
            unset($credentials['email']);
        }

        return parent::retrieveByCredentials($credentials);
    }
}
