<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tmowner extends Model
{
    protected $table = 'tmowner';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'c_trans',
        'c_org_id',
        'i_emp_own1',
        'n_emp_own1',
        'e_pos_own1',
        'i_emp_own2',
        'n_emp_own2',
    ];
}
