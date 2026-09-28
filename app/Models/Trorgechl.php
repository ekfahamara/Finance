<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trorgechl extends Model
{
    protected $table = 'trorgechl';

    protected $primaryKey = 'c_org_echl';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'c_org_echl',
        'e_org_echl',
    ];
}
