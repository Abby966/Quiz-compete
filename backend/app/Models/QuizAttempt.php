<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'competition_id',
        'attempt_number',
        'is_official',
        'status',
        'score',
        'correct_answers',
        'wrong_answers',
        'unanswered',
        'started_at',
        'submitted_at',
        'duration_seconds',
    ];

    protected $casts = [
        'is_official' => 'boolean',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function competition()
    {
        return $this->belongsTo(Competition::class);
    }

    public function answers()
    {
        return $this->hasMany(UserAnswer::class);
    }
}
