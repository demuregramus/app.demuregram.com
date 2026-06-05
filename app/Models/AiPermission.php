<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiPermission extends Model
{
    protected $fillable = [
        'user_id',
        'avatar_participation',
        'personalized_content',
        'face_recognition_tag_suggestions',
        'image_generation',
        'video_generation',
        'allow_friends_ai_collaboration',
    ];

    protected $casts = [
        'avatar_participation' => 'boolean',
        'personalized_content' => 'boolean',
        'face_recognition_tag_suggestions' => 'boolean',
        'image_generation' => 'boolean',
        'video_generation' => 'boolean',
        'allow_friends_ai_collaboration' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
