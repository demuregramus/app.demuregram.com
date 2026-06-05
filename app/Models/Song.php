<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\Casts\ModelTimestampCast;

class Song extends Model
{
    protected $guarded = [];

    protected $casts = [
        'allowed_regions' => 'array',
        'is_active' => 'boolean',
        'created_at' => ModelTimestampCast::class,
    ];

    /**
     * Scope a query to only include active songs.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
