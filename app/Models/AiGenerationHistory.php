<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGenerationHistory extends Model
{
    use HasUuids;

    protected $table = 'ai_generation_history';

    protected $fillable = [
        'user_id',
        'post_id',
        'prompt',
        'content_type',
        'generated_output',
        'metadata',
    ];

    protected $casts = [
        'generated_output' => 'array',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}
