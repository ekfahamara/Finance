<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trpay extends Model
{
    protected $table = 'trpay';

    protected $primaryKey = 'c_pay';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'c_pay',
        'e_pay',
    ];
}
