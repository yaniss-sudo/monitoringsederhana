<?php

namespace App\Http\Controllers;

use App\Models\Configuration;

class MonitoringController extends Controller
{
    public function index()
    {
        $config = Configuration::active();
        return view('pages.monitoring', compact('config'));
    }
}
