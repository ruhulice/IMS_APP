<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Requisitions extends Model
{
    use HasFactory;
    protected $table = 'requisitions';

    public $timestamps = false;

    protected $guarded = [];
}
