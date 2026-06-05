<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class AiGenerationJob extends Model
{
    use HasUuids;

    protected $table = 'ai_generation_jobs';

    protected $guarded = [];

    protected $casts = [
        'cost' => 'integer',
        'result_data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
