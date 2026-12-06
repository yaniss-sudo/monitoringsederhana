<?php

namespace App\Console\Commands;

use App\Models\Configuration;
use App\Models\Node;
use App\Models\SecurityLog;
use App\Models\WifiWave;
use Illuminate\Console\Command;

class NodeCreate extends Command
{
    protected $signature = 'wids:node-create
                            {name : Nama node, mis. "Node Lab"}
                            {--location= : Lokasi node}
                            {--adopt-legacy : Pindahkan data lama (tanpa node) ke node ini}';

    protected $description = 'Buat node ESP32 baru dan tampilkan token API-nya (hanya sekali).';

    public function handle(): int
    {
        [$plain, $hash] = Node::newToken();

        $node = new Node(['name' => $this->argument('name'), 'location' => $this->option('location')]);
        $node->token_hash = $hash;
        $node->save();

        if ($this->option('adopt-legacy')) {
            $w = WifiWave::whereNull('node_id')->update(['node_id' => $node->id]);
            $l = SecurityLog::whereNull('node_id')->update(['node_id' => $node->id]);
            $c = Configuration::whereNull('node_id')->update(['node_id' => $node->id]);
            $this->info("Data lama dipindahkan: {$w} sampel, {$l} log, {$c} konfigurasi.");
        }

        $this->info("Node #{$node->id} [{$node->name}] dibuat.");
        $this->line('Token (salin ke firmware ESP32, tidak akan ditampilkan lagi):');
        $this->line($plain);

        return self::SUCCESS;
    }
}
