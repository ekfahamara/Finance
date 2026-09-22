<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TmCashout extends Model
{
    protected $table = 'tmcashout';

    protected $primaryKey = 'i_inv_payrecpt';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'c_org_payrecpt',
        'i_inv_payrecpt',
        'c_inv_payrecpt',
        'd_inv_payrecpt',
        'e_inv_payrecpt',
        'c_busassc',
        'i_emp',
        'c_jour_stat',
        'c_org_jour',
        'i_jour',
        'i_entry',
        'd_entry',
        'c_org_id',
        'c_cy_acct',
        'v_inv_payrecpt',
    ];

    protected $casts = [
        'd_inv_payrecpt' => 'date',
        'd_entry' => 'datetime',
        'v_inv_payrecpt' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(TmCashoutItem::class, 'i_inv_payrecpt', 'i_inv_payrecpt');
    }
}
