<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemoDetails extends Model
{
    use HasFactory;
    protected $table = 'memodetails';

    public $timestamps = false;

    protected $guarded = [];
    //    protected $fillable = [
    //         'memoid',
    //         'categoryid',
    //         'subcategoryid',
    //         'techspecification',
    //         'quantity',
    //         'uom',
    //         'rate',
    //         'price',
    //     ];
}
