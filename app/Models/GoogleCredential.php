<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class GoogleCredential extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'user_id',
        'google_account_email',
        'calendar_id',
        'access_token',
        'refresh_token',
        'expires_at',
        'connected_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'connected_at' => 'datetime',
    ];

    /**
     * 連携元のユーザー
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
