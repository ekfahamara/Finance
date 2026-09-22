<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trbank extends Model
{
    protected $table = 'trbank';

    protected $primaryKey = 'c_bank';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'c_bank',
        'n_bank',
        'n_bank_branch',
        'a_bank',
        'n_city',
    ];
}
