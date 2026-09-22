<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trbankaccttype extends Model
{
    protected $table = 'trbankaccttype';

    protected $primaryKey = 'c_acct_type';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'c_acct_type',
        'e_acct_type',
    ];
}
