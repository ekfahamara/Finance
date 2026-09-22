<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tmcoh extends Model
{
    protected $table = 'tmcoh';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'c_org_id',
        'c_bank',
        'c_bank_accttype',
        'i_bank_acct',
        'c_cy_acct',
        'c_org_cur',
    ];
}
