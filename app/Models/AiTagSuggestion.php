<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTagSuggestion extends Model
{
    protected $fillable = [
        'media_id',
        'detected_user_id',
        'suggested_by_user_id',
        'status',
        'bounding_box',
    ];

    protected $casts = [
        'bounding_box' => 'array',
    ];

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function detectedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'detected_user_id');
    }

    public function suggestedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suggested_by_user_id');
    }
}
