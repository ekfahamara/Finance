<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vempsalpaylist extends Model
{
    protected $table = 'vempsalpaylist';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'd_proc_gaji',
        'c_bank_gaji',
        'c_emp_payloc',
        'c_org_cur',
        'c_cost',
        'i_inv_gaji',
        'v_emp_gaji',
        'c_org_id',
        'c_sal_paystat',
        'i_inv_payrecpt',
    ];

    protected function casts(): array
    {
        return [
            'd_proc_gaji' => 'date',
            'v_emp_gaji' => 'decimal:2',
        ];
    }
}
