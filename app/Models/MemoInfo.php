<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemoInfo extends Model
{
    use HasFactory;
    protected $table = 'memoinfo';

    public $timestamps = false;

    protected $guarded = [];
    // protected $fillable = [
    //     'memodate',
    //     'memoby',
    //     'status',
    //     'divisionid',
    //     'projectno',
    //     'totalamount',
    //     'reqpurpose',
    //     'created_at'
    // ];
}
