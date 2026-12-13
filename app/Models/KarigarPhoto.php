<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KarigarPhoto extends Model
{
    protected $fillable = ['mime', 'content'];
    protected $hidden = ['content'];
}
