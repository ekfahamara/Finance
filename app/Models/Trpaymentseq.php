<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trpaymentseq extends Model
{
    protected $table = 'trpaymentseq';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'c_org_id',
        'c_genseq',
        'i_genseq',
    ];

    protected $casts = [
        'i_genseq' => 'integer',
    ];
}
