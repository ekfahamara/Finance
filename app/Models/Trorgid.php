<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trorgid extends Model
{
    protected $table = 'trorgid';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'c_org_id',
        'c_org_idcur',
        'n_org_id',
    ];
}
