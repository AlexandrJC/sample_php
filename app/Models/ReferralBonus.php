<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ReferralBonus model
 * 
 * @property int $id
 * @property int $user_id
 * @property int $referred_user_id
 * @property float $amount
 * @property \DateTime $created_at
 * @property \DateTime $updated_at
 */
class ReferralBonus extends Model
{
    protected $table = 'referral_bonuses';

    protected $fillable = [
        'user_id',
        'referred_user_id',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'user_id' => 'integer',
        'referred_user_id' => 'integer',
    ];

    /**
     * Get the user who earned this bonus
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the user who was referred
     */
    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }
}
