<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'external_ref',
        'duration_minutes',
        'mac_address',
        'node_id',
        'activated_at',
        'expires_at',
        'status',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
        'expires_at'   => 'datetime',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }

    public function scopeUnused($query)
    {
        return $query->where('status', 'unused');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->greaterThan($this->expires_at);
    }

    /** Sisa menit sebelum voucher kedaluwarsa (0 jika sudah tidak aktif/kedaluwarsa). */
    public function remainingMinutes(): int
    {
        if ($this->expires_at === null) {
            return 0;
        }
        return max(0, (int) now()->diffInMinutes($this->expires_at, false));
    }
}
