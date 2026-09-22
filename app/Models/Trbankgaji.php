<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trbankgaji extends Model
{
    protected $table = 'trbankgaji';

    protected $primaryKey = 'c_bank_gaji';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'c_bank_gaji',
        'n_bank',
    ];
}
