<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Node extends Model
{
    /** Batas detik sejak data terakhir agar node dianggap online (config wids.node_online_window). */
    public static function onlineWindow(): int
    {
        return max(5, (int) config('wids.node_online_window', 20));
    }

    protected $fillable = ['name', 'location', 'is_active', 'access_mode', 'max_clients'];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'offline_notified' => 'boolean',
        'map_x'        => 'float',
        'map_y'        => 'float',
        'is_active'    => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    /** @return array{0:string,1:string} [token asli, hash untuk disimpan] */
    public static function newToken(): array
    {
        $plain = 'wids_' . bin2hex(random_bytes(24));

        return [$plain, hash('sha256', $plain)];
    }

    public static function findByToken(?string $token): ?self
    {
        if (!$token) {
            return null;
        }

        return static::where('token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->first();
    }

    /** Node yang sedang dipilih di dasbor (session), atau node pertama bila belum memilih. */
    public static function currentId(): ?int
    {
        $id = (int) session('node_id', 0);

        if ($id > 0 && static::whereKey($id)->exists()) {
            return $id;
        }

        $first = static::orderBy('id')->value('id');

        return $first ? (int) $first : null;
    }

    public static function current(): ?self
    {
        $id = static::currentId();

        return $id ? static::find($id) : null;
    }

    public function servers()
    {
        return $this->hasMany(Server::class);
    }

    public function silentSeconds(): ?int
    {
        return $this->last_seen_at ? max(0, now()->timestamp - $this->last_seen_at->timestamp) : null;
    }

    public function isOnline(): bool
    {
        $s = $this->silentSeconds();

        return $this->is_active && $s !== null && $s <= self::onlineWindow();
    }
}
