<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Node;

class IncidentController extends Controller
{
    public function index()
    {
        $incidents = Incident::orderByRaw("CASE WHEN status = 'OPEN' THEN 0 ELSE 1 END")
            ->orderByDesc('last_event_at')
            ->paginate(20);
        $names = Node::pluck('name', 'id');

        return view('pages.incidents', compact('incidents', 'names'));
    }

    public function resolve(Incident $incident)
    {
        $incident->update(['status' => 'RESOLVED', 'resolved_at' => now()]);

        return redirect()->route('incidents.index')->with('success', 'Insiden ditandai selesai.');
    }
}
