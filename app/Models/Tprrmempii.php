<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tprrmempii extends Model
{
    protected $table = 'tprrmempii';

    protected $primaryKey = 'i_emp';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'i_emp',
        'n_emp',
        'c_org_cur',
    ];
}
