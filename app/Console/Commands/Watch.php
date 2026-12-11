<?php

namespace App\Console\Commands;

use App\Models\Node;
use App\Models\SecurityLog;
use Illuminate\Console\Command;

class Watch extends Command
{
    protected $signature = 'wids:watch
                            {--once : Jalankan satu putaran lalu berhenti}
                            {--interval=3 : Jeda antar putaran (detik)}';

    protected $description = 'Pengawas node: catat insiden (dan kirim Telegram) saat node offline atau kembali online.';

    public function handle(): int
    {
        $this->info('Pengawas node berjalan. Tekan Ctrl+C untuk berhenti.');

        do {
            $this->tick();
            if ($this->option('once')) {
                break;
            }
            sleep(max(1, (int) $this->option('interval')));
        } while (true);

        return self::SUCCESS;
    }

    private function tick(): void
    {
        $limit = (int) config('wids.node_offline_after', 30);

        Node::where('is_active', true)->whereNotNull('last_seen_at')->get()->each(function (Node $n) use ($limit) {
            $silent = $n->silentSeconds();

            if ($silent > $limit && !$n->offline_notified) {
                SecurityLog::create([
                    'node_id'      => $n->id,
                    'category'     => 'NODE_OFFLINE',
                    'severity'     => 'CRITICAL',
                    'metric_value' => "Senyap {$silent} detik",
                    'details'      => "Node “{$n->name}” berhenti mengirim data",
                    'status'       => 'OPEN',
                ]);
                $n->forceFill(['offline_notified' => true])->save();
                $this->warn("[{$n->name}] OFFLINE");
            } elseif ($silent <= Node::onlineWindow() && $n->offline_notified) {
                SecurityLog::create([
                    'node_id'      => $n->id,
                    'category'     => 'NODE_ONLINE',
                    'severity'     => 'INFO',
                    'metric_value' => 'Data masuk kembali',
                    'details'      => "Node “{$n->name}” kembali online",
                    'status'       => 'RESOLVED',
                ]);
                $n->forceFill(['offline_notified' => false])->save();
                $this->info("[{$n->name}] kembali online");
            }
        });
    }
}
