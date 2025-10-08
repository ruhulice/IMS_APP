<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RequisitionsDetail extends Model
{
    use HasFactory;
    protected $table = 'requisitionsdetail';

    public $timestamps = false;

    protected $guarded = [];
}
