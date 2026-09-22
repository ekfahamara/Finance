<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VempSalPay extends Model
{
    protected $table = 'vempsalpay';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'd_proc_gaji',
        'c_org_echl',
        'c_org_cur',
        'i_jour',
        'c_bank_gaji',
        'c_emp_payloc',
        'c_cost',
        'v_emp_tunjgaji',
        'v_emp_potgaji',
        'v_gaji_bersih',
    ];

    protected function casts(): array
    {
        return [
            'd_proc_gaji' => 'date',
            'v_emp_tunjgaji' => 'decimal:2',
            'v_emp_potgaji' => 'decimal:2',
            'v_gaji_bersih' => 'decimal:2',
        ];
    }
}
