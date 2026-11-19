<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tmpp10 extends Model
{
    protected $table = 'tmpp10';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'c_cost',
        'e_pp10',
    ];
}
