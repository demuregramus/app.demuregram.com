<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreatorSubscription extends Model
{
    protected $table = 'creator_subscriptions';

    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function isValid()
    {
        return is_null($this->expires_at) || $this->expires_at->isFuture();
    }
}
