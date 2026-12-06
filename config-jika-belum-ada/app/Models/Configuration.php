<?php

namespace App\Models;

use App\Models\Concerns\BelongsToNode;
use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
    use BelongsToNode;

    protected $fillable = [
        'node_id', 'profile_name', 'server_ip', 'esp_ip', 'target_ssid',
        'target_bssid', 'channel', 'csi_threshold', 'dos_limit',
        'sampling_interval', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'csi_threshold' => 'float',
    ];

    /**
     * Profil aktif milik satu node. Bila node belum punya profil,
     * dipakai profil bawaan (node_id kosong) sebagai cadangan.
     */
    public static function activeFor(?int $nodeId): ?self
    {
        return self::query()->forNode($nodeId)->where('is_active', true)->first()
            ?? self::query()->forNode($nodeId)->latest()->first()
            ?? self::query()->whereNull('node_id')->where('is_active', true)->first();
    }

    /** Profil aktif untuk node yang sedang dipilih di dasbor. */
    public static function active(): ?self
    {
        return self::activeFor(Node::currentId());
    }
}
