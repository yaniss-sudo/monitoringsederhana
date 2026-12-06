<?php

namespace App\Models;

use App\Models\Concerns\BelongsToNode;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use BelongsToNode;

    /** Perangkat dianggap terhubung bila terlihat di daftar klien ESP32 dalam rentang ini (detik). */
    public const CONNECTED_WINDOW = 10;

    protected $fillable = ['node_id', 'mac', 'name', 'status', 'connected', 'rssi', 'deny_count',
        'connect_count', 'first_seen_at', 'last_seen_at'];

    protected $casts = [
        'connected'     => 'boolean',
        'first_seen_at' => 'datetime',
        'last_seen_at'  => 'datetime',
    ];

    public function node()
    {
        return $this->belongsTo(Node::class);
    }

    public static function normalize(string $mac): string
    {
        return strtoupper(trim($mac));
    }

    /** MAC acak (bit "locally administered"), umum di HP modern: bukan identitas permanen. */
    public function isRandomized(): bool
    {
        return (hexdec(substr($this->mac, 0, 2)) & 0x02) === 0x02;
    }

    public function isConnectedNow(): bool
    {
        return $this->connected
            && $this->last_seen_at
            && now()->timestamp - $this->last_seen_at->timestamp <= self::CONNECTED_WINDOW;
    }
}
