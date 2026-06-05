<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTrainingAsset extends Model
{
    protected $fillable = [
        'user_id',
        'file_path',
        'type',
        'angle',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
