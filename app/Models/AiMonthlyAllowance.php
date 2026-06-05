<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiMonthlyAllowance extends Model
{
    protected $table = 'ai_monthly_allowances';

    protected $guarded = [];

    protected $casts = [
        'credits_issued' => 'integer',
        'credits_used' => 'integer',
        'credits_purchased' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
