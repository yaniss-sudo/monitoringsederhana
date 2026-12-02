<?php

namespace App\Models;

use App\Models\Concerns\BelongsToNode;
use Illuminate\Database\Eloquent\Model;

class SecurityLog extends Model
{
    use BelongsToNode;

    protected $fillable = ['node_id', 'category', 'severity', 'metric_value', 'source_mac', 'details', 'status'];
}
