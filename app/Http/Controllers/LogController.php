<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\SecurityLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogController extends Controller
{
    private function filtered(Request $request)
    {
        $query = SecurityLog::query()->forNode(Node::currentId())->latest();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $logs = $this->filtered($request)->paginate(20)->withQueryString();

        return view('pages.logs', compact('logs'));
    }

    public function export(Request $request): StreamedResponse
    {
        $logs = $this->filtered($request)->get();
        $filename = 'wids-logs-' . now()->format('Y-m-d_His') . '.csv';

        $callback = function () use ($logs) {
            $out = fopen('php://output', 'w');
            // BOM agar karakter non-ASCII tampil benar saat dibuka di Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Waktu', 'Kategori', 'Tingkat', 'Metrik', 'Sumber MAC', 'Detail', 'Status']);

            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->category,
                    $log->severity,
                    $log->metric_value,
                    $log->source_mac,
                    $log->details,
                    $log->status,
                ]);
            }

            fclose($out);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function toggleStatus(SecurityLog $log)
    {
        $log->update([
            'status' => $log->status === 'OPEN' ? 'RESOLVED' : 'OPEN',
        ]);

        return redirect()->route('logs.index')->with('success', 'Status log diperbarui.');
    }

    public function destroy(SecurityLog $log)
    {
        $log->delete();
        return redirect()->route('logs.index')->with('success', 'Entri log dihapus.');
    }

    public function purge()
    {
        // Hanya log milik node yang sedang dipilih, bukan seluruh node.
        SecurityLog::forNode(Node::currentId())->delete();
        return redirect()->route('logs.index')->with('success', 'Riwayat log node ini dibersihkan.');
    }
}
