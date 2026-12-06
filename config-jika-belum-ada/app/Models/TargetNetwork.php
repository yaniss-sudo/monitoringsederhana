<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TargetNetwork extends Model
{
    protected $fillable = ['ssid', 'bssid', 'channel', 'rssi', 'security', 'is_target'];

    protected $casts = ['is_target' => 'boolean'];
}
