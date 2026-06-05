<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostUnlock extends Model
{
    protected $table = 'post_unlocks';

    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
