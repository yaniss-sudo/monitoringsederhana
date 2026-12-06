<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Incident extends Model
{
    protected $fillable = [
        'category', 'severity', 'source', 'node_ids', 'event_count', 'status',
        'first_event_at', 'last_event_at', 'resolved_at',
    ];

    protected $casts = [
        'node_ids'       => 'array',
        'first_event_at' => 'datetime',
        'last_event_at'  => 'datetime',
        'resolved_at'    => 'datetime',
    ];

    public function label(): string
    {
        return SecurityLog::categoryLabel($this->category);
    }

    /** @return \Illuminate\Support\Collection<int,string> nama node yang terlibat */
    public function nodeNames(\Illuminate\Support\Collection $names)
    {
        return collect($this->node_ids)->map(fn ($id) => $names[$id] ?? "Node #{$id} (dihapus)");
    }
}
