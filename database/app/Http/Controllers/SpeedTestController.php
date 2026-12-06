<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\Node;
use App\Models\SecurityLog;
use App\Models\WifiWave;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SpeedTestController extends Controller
{
    public function index()
    {
        $nid = Node::currentId();
        $config = Configuration::activeFor($nid);
        $latestWave = WifiWave::forNode($nid)->latest('id')->first();
        $history = SecurityLog::forNode($nid)->where('category', 'SPEED_TEST')->latest()->take(15)->get();

        return view('pages.test-speed', compact('config', 'latestWave', 'history'));
    }

    public function wanProbe()
    {
        // 1. Uji DNS Resolution Latency
        $dnsStart = microtime(true);
        gethostbyname('cloudflare.com');
        $dnsMs = round((microtime(true) - $dnsStart) * 1000, 1);

        // 2. Uji Kecepatan Download WAN (unduh payload uji 2 MB dari Cloudflare Speedtest)
        $downloadMbps = 0.0;
        $wanStatus = 'OFFLINE / TIMEOUT';

        try {
            $dlStart = microtime(true);
            $response = Http::timeout(8)->get('https://speed.cloudflare.com/__down?bytes=2000000');
            $elapsed = microtime(true) - $dlStart;

            if ($response->successful() && $elapsed > 0) {
                $bytes = strlen($response->body());
                $downloadMbps = round(($bytes * 8) / ($elapsed * 1000000), 2);
                $wanStatus = 'CONNECTED';
            }
        } catch (\Throwable $e) {
            $wanStatus = 'UNREACHABLE';
        }

        // 3. Ambil telemetri link lokal ESP32 terbaru
        $nid = Node::currentId();
        $latestWave = WifiWave::forNode($nid)->latest('id')->first();
        $espOnline = (bool) Node::current()?->isOnline() && $latestWave;

        $gwRtt      = $espOnline ? $latestWave->gateway_rtt : 0;
        $pktLoss    = $espOnline ? $latestWave->packet_loss : 100;
        $uploadKbps = $espOnline ? $latestWave->upload_kbps : 0;

        SecurityLog::create([
            'node_id'      => $nid,
            'category'     => 'SPEED_TEST',
            'severity'     => ($downloadMbps < 2 || $pktLoss > 10) ? 'WARNING' : 'INFO',
            'metric_value' => "DL={$downloadMbps} Mbps | GW_RTT={$gwRtt}ms | Loss={$pktLoss}%",
            'details'      => "DNS={$dnsMs}ms | ESP_UL={$uploadKbps} Kbps | WAN={$wanStatus}",
            'status'       => 'RESOLVED',
        ]);

        return response()->json([
            'download_mbps' => $downloadMbps,
            'dns_ms'        => $dnsMs,
            'wan_status'    => $wanStatus,
            'gateway_rtt'   => $gwRtt,
            'packet_loss'   => $pktLoss,
            'upload_kbps'   => $uploadKbps,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'latency_ms' => 'required|numeric',
            'jitter_ms'  => 'required|numeric',
            'pps'        => 'required|integer',
        ]);

        SecurityLog::create([
            'node_id'      => Node::currentId(),
            'category'     => 'SPEED_TEST',
            'severity'     => $data['latency_ms'] > 150 ? 'WARNING' : 'INFO',
            'metric_value' => "API_RTT={$data['latency_ms']}ms | Jitter={$data['jitter_ms']}ms",
            'details'      => "Probe API lokal pada laju {$data['pps']} pkt/s",
            'status'       => 'RESOLVED',
        ]);

        return response()->json(['status' => 'saved']);
    }
}
