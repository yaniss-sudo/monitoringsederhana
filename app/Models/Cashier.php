<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cashier extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'name',
        'nik',
        'email',
        'phone',
        'address',
        'ktp_photo_url',
        'selfie_photo_url',
        'password',
        'node_id',
        'status',
    ];

    protected $hidden = [
        'password',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }
}
