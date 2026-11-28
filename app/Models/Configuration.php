<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuration extends Model
{
    protected $fillable = [
        'profile_name', 'server_ip', 'esp_ip', 'target_ssid',
        'target_bssid', 'channel', 'csi_threshold', 'dos_limit',
        'sampling_interval', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'csi_threshold' => 'float',
    ];

    public static function active(): ?self
    {
        return self::where('is_active', true)->first() ?? self::latest()->first();
    }
}
