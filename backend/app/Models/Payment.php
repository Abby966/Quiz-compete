<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
    'user_id',
    'competition_id',
    'reference',
    'amount',
    'method',
    'status',
    'approved_by',
    'approved_at',
    'admin_notes',
];
    public function user()
{
    return $this->belongsTo(User::class);
}

public function competition()
{
    return $this->belongsTo(Competition::class);
}
    //
}
