<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiCreditTransaction extends Model
{
    protected $table = 'ai_credit_transactions';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'integer',
        'metadata' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
