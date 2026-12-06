<?php

namespace App\Models;

use App\Models\Concerns\BelongsToNode;
use App\Services\IncidentCorrelator;
use App\Services\TelegramNotifier;
use Illuminate\Database\Eloquent\Model;

class SecurityLog extends Model
{
    use BelongsToNode;

    protected $fillable = ['node_id', 'incident_id', 'category', 'severity', 'metric_value', 'source_mac', 'details', 'status'];

    public const LABELS = [
        'AI_ANOMALY'       => 'Anomali adaptif (AI)',
        'CSI_MOTION'       => 'Gerakan CSI',
        'DEAUTH_FLOOD'     => 'Deauth / disassoc flood',
        'EVIL_TWIN_AP'     => 'Evil twin / rogue AP',
        'PROBE_FLOOD'      => 'Probe flood',
        'LINK_DEGRADATION' => 'Degradasi link',
        'BEACON_FLOOD'     => 'Beacon flood',
        'SPEED_TEST'       => 'Speed test',
        'SERVER_DOWN'      => 'Server tidak merespons',
        'SERVER_RECOVERED' => 'Server pulih',
        'NODE_OFFLINE'     => 'Node offline',
        'NODE_ONLINE'      => 'Node kembali online',
        'UNKNOWN_DEVICE'   => 'Perangkat tak dikenal',
        'BLOCKED_ATTEMPT'  => 'Perangkat diblokir mencoba terhubung',
        'AUTH_FLOOD'       => 'Auth/asosiasi flood ke AP',
        'CLIENT_FLOOD'     => 'Klien membanjiri trafik',
    ];

    public static function categoryLabel(string $category): string
    {
        return self::LABELS[$category] ?? $category;
    }

    protected static function booted(): void
    {
        // Setiap log baru: cek korelasi antar node, lalu kirim notifikasi Telegram.
        // Keduanya tidak boleh menggagalkan penyimpanan data dari ESP32.
        static::created(function (SecurityLog $log) {
            try {
                app(IncidentCorrelator::class)->handle($log);
            } catch (\Throwable $e) {
                report($e);
            }
            try {
                app(TelegramNotifier::class)->notifyLog($log);
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
