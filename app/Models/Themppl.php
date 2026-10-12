<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Themppl extends Model
{
    protected $table = 'themppl';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'D_PROC_GAJI',
        'I_EMP',
        'I_EMP_REF',
        'I_BANK_ACCT',
        'N_EMP_PL',
        'N_BANK',
        'A_BANK',
        'V_EMP_PRDPAY',
        'C_ORG_CUR',
        'C_SAL_PAYSTAT',
        'C_ORG_PAYRECPT',
        'I_INV_PAYRECPT',
    ];

    protected $casts = [
        'D_PROC_GAJI' => 'date',
        'V_EMP_PRDPAY' => 'decimal:2',
    ];
}
