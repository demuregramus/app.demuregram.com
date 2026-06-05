<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiCreditWallet extends Model
{
    protected $table = 'ai_credit_wallets';

    protected $guarded = [];

    protected $casts = [
        'ai_credit_balance' => 'integer',
        'credits_used_this_month' => 'integer',
        'credits_purchased' => 'integer',
        'last_reset_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
