<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TmCashoutItem extends Model
{
    protected $table = 'tmcashoutitem';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'c_org_payrecpt',
        'i_inv_payrecpt',
        'c_org_ref',
        'i_inv_payrecref',
        'c_org_req',
        'c_cost',
        'c_inv_pay',
        'i_inv_payckbglc',
        'd_inv',
        'c_pay',
        'c_bank',
        'i_bank_acct',
        'c_bank_accttype',
        'c_cy_acct',
        'c_pgm',
        'c_pgm_sub',
        'c_pgm_ver',
        'c_cy',
        'v_inv',
        'v_cy_conv',
        'v_inv_payrecpt',
        'v_idr',
        'c_cost_dbcr',
        'v_inv_srce',
        'e_inv_precptitm',
        'c_cost_cntl',
        'i_pay_check',
        'i_bank_note',
        'd_bank_note',
    ];

    protected $casts = [
        'd_inv' => 'date',
        'd_bank_note' => 'date',
        'v_inv' => 'decimal:2',
        'v_cy_conv' => 'decimal:4',
        'v_inv_payrecpt' => 'decimal:2',
        'v_idr' => 'decimal:2',
        'v_inv_srce' => 'decimal:2',
    ];

    public function cashout(): BelongsTo
    {
        return $this->belongsTo(TmCashout::class, 'i_inv_payrecpt', 'i_inv_payrecpt');
    }
}
