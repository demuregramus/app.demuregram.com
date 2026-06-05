<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiRateLimit extends Model
{
    protected $table = 'ai_rate_limits';

    protected $guarded = [];

    protected $casts = [
        'count' => 'integer',
        'window_start' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
