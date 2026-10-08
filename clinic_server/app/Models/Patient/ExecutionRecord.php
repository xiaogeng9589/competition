<?php

namespace App\Models\Patient;

use Illuminate\Database\Eloquent\Model;

class ExecutionRecord extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['items' => 'array'];
}
