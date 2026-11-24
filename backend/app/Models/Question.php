<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{

protected $fillable = [
    'category_id',
    'question_text',
    'explanation',
    'difficulty',
    'is_active',
];

public function options()
{
    return $this->hasMany(QuestionOption::class)->orderBy('position');
}
public function competitions()
{
    return $this->belongsToMany(
        Competition::class,
        'competition_questions'
    )->withPivot(['points', 'position']);
}

    //
}
