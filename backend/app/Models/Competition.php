<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Competition extends Model
{
    protected $fillable = [
        'category_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'total_questions',
        'entry_fee',
        'status',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(
            Question::class,
            'competition_questions',
            'competition_id',
            'question_id'
        )
        ->withPivot(['points', 'position'])
        ->withTimestamps();
    }
}
