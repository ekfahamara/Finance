<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tmemppl extends Model
{
    protected $table = 'tmemppl';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'i_emp',
        'n_emp_pl',
        'c_org_cur',
        'i_acct_pl',
        'n_bank_pl',
        'c_type',
        'v_emp_prdpay',
        'd_start',
        'd_finish',
    ];

    protected $casts = [
        'v_emp_prdpay' => 'decimal:2',
        'd_start' => 'date',
        'd_finish' => 'date',
    ];
}
