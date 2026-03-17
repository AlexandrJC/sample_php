<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * EmailLog model
 * 
 * @property int $id
 * @property int $user_id
 * @property string $email_type
 * @property string $status
 * @property \DateTime $sent_at
 * @property \DateTime $created_at
 * @property \DateTime $updated_at
 */
class EmailLog extends Model
{
    protected $table = 'email_logs';

    protected $fillable = [
        'user_id',
        'email_type',
        'status',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'user_id' => 'integer',
    ];

    /**
     * Get the user associated with this email log
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
