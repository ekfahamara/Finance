<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun login aplikasi: tabel TMGAJIADM (skema DBADMSI).
 */
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Kolom email, dipakai provider auth untuk mencari akun saat login. */
    public const EMAIL = 'i_gaji_admemail';

    public const CREATED_AT = 'd_entry';

    public const UPDATED_AT = 'd_update';

    protected $table = 'tmgajiadm';

    protected $primaryKey = 'i_gaji_adm';

    protected $authPasswordName = 'c_gaji_admpswd';

    protected $rememberTokenName = 'd_gaji_retoken';

    protected $fillable = [
        'n_gaji_admname',
        'i_gaji_admemail',
        'c_gaji_admpswd',
        'd_gaji_emailverif',
        'd_gaji_retoken',
    ];

    protected $hidden = [
        'c_gaji_admpswd',
        'd_gaji_retoken',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function getFilamentName(): string
    {
        return (string) $this->n_gaji_admname;
    }

    /** Nama tampilan ($user->name), dipakai mis. sebagai "dicetak oleh". */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->n_gaji_admname);
    }

    protected function casts(): array
    {
        return [
            'd_gaji_emailverif' => 'datetime',
            'c_gaji_admpswd' => 'hashed',
        ];
    }
}
