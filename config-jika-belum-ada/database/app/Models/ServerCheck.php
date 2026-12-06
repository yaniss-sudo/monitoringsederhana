<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServerCheck extends Model
{
    public $timestamps = false;

    protected $fillable = ['server_id', 'node_id', 'ok', 'latency_ms', 'created_at'];

    protected $casts = [
        'ok'         => 'boolean',
        'latency_ms' => 'float',
        'created_at' => 'datetime',
    ];
}
