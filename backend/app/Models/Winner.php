<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Winner extends Model
{
    protected $fillable = [
    'competition_id',
    'user_id',
    'quiz_attempt_id',
    'position',
    'final_score',
    'prize_description',
    'prize_value',
];

public function user()
{
    return $this->belongsTo(\App\Models\User::class);
}

public function competition()
{
    return $this->belongsTo(\App\Models\Competition::class);
}
    //
}
