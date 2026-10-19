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
        'd_proc_gaji',
        'i_emp',
        'i_emp_ref',
        'i_bank_acct',
        'n_emp_pl',
        'n_bank',
        'a_bank',
        'v_emp_prdpay',
        'c_org_cur',
        'c_sal_paystat',
        'c_org_payrecpt',
        'i_inv_payrecpt',
    ];

    protected $casts = [
        'd_proc_gaji' => 'date',
        'v_emp_prdpay' => 'decimal:2',
    ];
}
