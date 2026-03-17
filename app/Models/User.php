<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * User model
 * 
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $email_verified_at
 * @property int $referrer_id
 * @property float $bonus_balance
 * @property int $total_referrals
 * @property bool $welcome_email_sent
 * @property bool $is_banned
 * @property \DateTime $created_at
 * @property \DateTime $updated_at
 */
class User extends Model
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'referrer_id',
        'bonus_balance',
        'total_referrals',
        'welcome_email_sent',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'bonus_balance' => 'decimal:2',
        'total_referrals' => 'integer',
        'welcome_email_sent' => 'boolean',
        'is_banned' => 'boolean',
    ];

    /**
     * Get the referrer of this user
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    /**
     * Get all users referred by this user
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referrer_id');
    }

    /**
     * Get bonuses earned by this user
     */
    public function bonuses(): HasMany
    {
        return $this->hasMany(ReferralBonus::class, 'user_id');
    }
}
