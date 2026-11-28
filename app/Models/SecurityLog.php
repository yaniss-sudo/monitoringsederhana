<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecurityLog extends Model
{
    protected $fillable = ['category', 'severity', 'metric_value', 'source_mac', 'details', 'status'];
}
