<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tmgirocek extends Model
{
    protected $table = 'tmgirocek';

    protected $primaryKey = 'i_pay_cekbg';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'i_bank_acct',
        'i_pay_cekbg',
        'c_emp_appr',
        'e_emp_appr',
        'c_cy_acct',
        'v_inv_payrecpt',
        'd_inv_payrecpt',
    ];

    protected $casts = [
        'd_inv_payrecpt' => 'date',
        'v_inv_payrecpt' => 'decimal:2',
    ];
}
