<?php

namespace App\Http\Controllers;

use App\Models\Configuration;
use App\Models\Node;

class MonitoringController extends Controller
{
    public function index()
    {
        $config = Configuration::activeFor(Node::currentId());
        return view('pages.monitoring', compact('config'));
    }
}
