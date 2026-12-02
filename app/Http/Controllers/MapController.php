<?php

namespace App\Http\Controllers;

use App\Models\Node;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class MapController extends Controller
{
    private function imageFile(): ?string
    {
        $found = glob(public_path('uploads/denah.*')) ?: [];

        return $found[0] ?? null;
    }

    public function index()
    {
        $file = $this->imageFile();
        $imageUrl = $file ? asset('uploads/' . basename($file)) . '?v=' . filemtime($file) : null;
        $nodes = Node::orderBy('id')->get(['id', 'name', 'location', 'map_x', 'map_y']);

        return view('pages.map', compact('imageUrl', 'nodes'));
    }

    public function upload(Request $request)
    {
        $request->validate([
            // SVG sengaja tidak diizinkan (bisa memuat skrip).
            'denah' => 'required|file|mimes:png,jpg,jpeg,webp|mimetypes:image/png,image/jpeg,image/webp|max:4096',
        ]);

        $ext = strtolower($request->file('denah')->guessExtension() ?: 'png');
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            return back()->withErrors(['denah' => 'Format gambar tidak didukung.']);
        }

        File::ensureDirectoryExists(public_path('uploads'));
        foreach (glob(public_path('uploads/denah.*')) ?: [] as $old) {
            @unlink($old);
        }
        $request->file('denah')->move(public_path('uploads'), 'denah.' . $ext); // nama tetap, bukan dari input

        return redirect()->route('map.index')->with('success', 'Denah diperbarui.');
    }

    public function destroyImage()
    {
        foreach (glob(public_path('uploads/denah.*')) ?: [] as $old) {
            @unlink($old);
        }

        return redirect()->route('map.index')->with('success', 'Gambar denah dihapus.');
    }

    public function position(Request $request, Node $node)
    {
        $data = $request->validate([
            'x' => 'required|numeric|between:0,100',
            'y' => 'required|numeric|between:0,100',
        ]);

        $node->forceFill(['map_x' => round($data['x'], 2), 'map_y' => round($data['y'], 2)])->save();

        return response()->json(['ok' => true]);
    }
}
