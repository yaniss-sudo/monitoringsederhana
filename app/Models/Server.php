<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Server extends Model
{
    protected $fillable = ['node_id', 'name', 'host', 'port', 'type', 'enabled'];

    protected $casts = [
        'enabled'           => 'boolean',
        'port'              => 'integer',
        'last_latency_ms'   => 'float',
        'last_checked_at'   => 'datetime',
        'status_changed_at' => 'datetime',
    ];

    public function node()
    {
        return $this->belongsTo(Node::class);
    }

    public function checks()
    {
        return $this->hasMany(ServerCheck::class);
    }

    public function address(): string
    {
        return $this->host . ($this->type === 'tcp' && $this->port ? ':' . $this->port : '');
    }

    /** Status untuk ditampilkan: DISABLED, UNKNOWN (basi / node offline), UP, atau DOWN. */
    public function displayState(?Node $node = null): string
    {
        if (!$this->enabled) {
            return 'DISABLED';
        }

        $node ??= $this->node;
        $fresh = $this->last_checked_at
            && (now()->timestamp - $this->last_checked_at->timestamp) <= config('wids.server_stale_after', 60);

        if (!$node || !$node->isOnline() || !$fresh) {
            return 'UNKNOWN';
        }

        return $this->status;
    }
}
