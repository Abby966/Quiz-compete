<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'is_active',
    ];

    public function competitions()
    {
        return $this->hasMany(Competition::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }
}