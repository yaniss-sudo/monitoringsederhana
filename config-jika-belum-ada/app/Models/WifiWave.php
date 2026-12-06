<?php

namespace App\Models;

use App\Models\Concerns\BelongsToNode;
use Illuminate\Database\Eloquent\Model;

class WifiWave extends Model
{
    use BelongsToNode;

    protected $fillable = [
        'node_id', 'wave', 'threshold', 'detected', 'pps',
        'gateway_rtt', 'packet_loss', 'upload_kbps',
        'deauth_pps', 'beacon_pps', 'probe_pps',
        'rogue_ap_count', 'rogue_bssid',
    ];

    protected $casts = [
        'wave'          => 'float',
        'threshold'     => 'float',
        'detected'      => 'boolean',
        'pps'           => 'integer',
        'deauth_pps'    => 'integer',
        'beacon_pps'    => 'integer',
        'anomaly_score' => 'float',
    ];
}
