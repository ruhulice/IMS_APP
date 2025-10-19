<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApprovalRole extends Model
{
    use HasFactory;
    protected $table = 'approvalrole';

    public $timestamps = false;

    protected $guarded = [];
}
