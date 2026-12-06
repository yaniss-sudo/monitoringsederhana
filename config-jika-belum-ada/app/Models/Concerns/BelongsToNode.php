<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToNode
{
    /** Batasi query ke satu node. Null berarti data lama yang belum punya node. */
    public function scopeForNode(Builder $query, ?int $nodeId): Builder
    {
        return $nodeId === null
            ? $query->whereNull('node_id')
            : $query->where('node_id', $nodeId);
    }
}
