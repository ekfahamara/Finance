<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trorg extends Model
{
    protected $table = 'trorg';

    protected $primaryKey = 'c_org_cur';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'c_org_cur',
        'n_org',
    ];
}
