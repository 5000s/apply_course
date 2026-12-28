<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LineAccount extends Model
{
    protected $table = 'line_accounts';

    protected $fillable = ['member_id', 'line_user_id'];
}
