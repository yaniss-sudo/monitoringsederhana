<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Node;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VoucherController extends Controller
{
    /**
     * Endpoint dipanggil oleh ESP32 saat client memasukkan voucher (Captive Portal API)
     */
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'code'        => 'required|string|max:16',
            'mac_address' => 'required|string|max:17',
        ]);

        $code = strtoupper(trim($validated['code']));
        $mac  = Device::normalize($validated['mac_address']);
        $node = $request->attributes->get('node');

        $voucher = Voucher::where('code', $code)->first();

        if (!$voucher) {
            return response()->json([
                'authorized' => false,
                'message'    => 'Kode voucher tidak ditemukan.',
            ], 404);
        }

        // Validasi Node: voucher yang terikat pada node tertentu tidak boleh dipakai di node lain
        if ($voucher->node_id !== null && $node && (int) $voucher->node_id !== (int) $node->id) {
            $ownerNodeName = $voucher->node?->name ?? "Node #{$voucher->node_id}";
            return response()->json([
                'authorized' => false,
                'message'    => "Voucher ini hanya berlaku di lokasi {$ownerNodeName}.",
            ], 403);
        }

        if ($voucher->status === 'expired' || $voucher->isExpired()) {
            $voucher->update(['status' => 'expired']);
            return response()->json([
                'authorized' => false,
                'message'    => 'Masa aktif voucher sudah habis.',
            ], 403);
        }

        if ($voucher->status === 'unused') {
            $voucher->update([
                'mac_address'  => $mac,
                'node_id'      => $voucher->node_id ?? $node?->id,
                'activated_at' => now(),
                'expires_at'   => now()->addMinutes($voucher->duration_minutes),
                'status'       => 'active',
            ]);
        } elseif ($voucher->mac_address !== $mac) {
            return response()->json([
                'authorized' => false,
                'message'    => 'Voucher sedang digunakan oleh perangkat lain.',
            ], 403);
        }

        if ($node) {
            Device::updateOrCreate(
                ['node_id' => $node->id, 'mac' => $mac],
                ['status' => 'allowed', 'last_seen_at' => now()]
            );
        }

        $remainingSeconds = max(0, now()->diffInSeconds($voucher->expires_at, false));

        return response()->json([
            'authorized'        => true,
            'mac_address'       => $mac,
            'remaining_seconds' => $remainingSeconds,
            'message'           => 'Login berhasil.',
        ]);
    }

    /**
     * Sinkronisasi daftar MAC aktif ke ESP32 secara berkala
     */
    public function activeClients(Request $request)
    {
        Voucher::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $node = $request->attributes->get('node');

        $active = Voucher::where('status', 'active')
            ->when($node, fn ($q) => $q->where('node_id', $node->id))
            ->get(['mac_address', 'expires_at'])
            ->map(fn ($v) => [
                'mac'               => $v->mac_address,
                'remaining_seconds' => max(0, now()->diffInSeconds($v->expires_at, false)),
            ]);

        return response()->json([
            'clients' => $active,
        ]);
    }

    /**
     * Halaman manajemen voucher di dashboard admin
     */
    public function index(Request $request)
    {
        Voucher::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $query = Voucher::with('node');

        $rawStatus = strtolower(trim((string) $request->input('status', 'all')));
        $status = in_array($rawStatus, ['all', 'unused', 'active', 'expired'], true)
            ? $rawStatus
            : 'all';

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('code', 'like', $like)
                  ->orWhere('mac_address', 'like', strtoupper($like));
            });
        }

        $vouchers = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total'   => Voucher::count(),
            'unused'  => Voucher::unused()->count(),
            'active'  => Voucher::active()->count(),
            'expired' => Voucher::expired()->count(),
        ];

        return view('pages.vouchers', compact('vouchers', 'stats', 'status', 'search'));
    }

    /**
     * Generate voucher baru (dipanggil dari halaman admin WIDS)
     */
    public function generate(Request $request)
    {
        $request->validate([
            'count'            => 'required|integer|min:1|max:50',
            'duration_minutes' => 'required|integer|min:5|max:10080',
            'node_id'          => 'nullable|exists:nodes,id',
        ]);

        $created = 0;
        for ($i = 0; $i < $request->count; $i++) {
            Voucher::create([
                'code'             => strtoupper(Str::random(6)),
                'duration_minutes' => $request->duration_minutes,
                'node_id'          => $request->input('node_id'),
                'status'           => 'unused',
            ]);
            $created++;
        }

        return back()->with('success', $created . ' voucher berhasil dibuat.');
    }

    /**
     * Hapus satu voucher
     */
    public function destroy(Voucher $voucher)
    {
        $voucher->delete();
        return back()->with('success', 'Voucher ' . $voucher->code . ' berhasil dihapus.');
    }

    /**
     * Cabut/putus akses voucher yang sedang aktif
     */
    public function revoke(Request $request, Voucher $voucher)
    {
        if ($voucher->status !== 'active') {
            return back()->with('error', 'Hanya voucher berstatus aktif yang dapat dicabut.');
        }

        $voucher->update(['status' => 'expired']);

        if ($voucher->mac_address) {
            Device::where('mac', $voucher->mac_address)
                  ->when($voucher->node_id, fn ($q) => $q->where('node_id', $voucher->node_id))
                  ->where('status', 'allowed')
                  ->update(['status' => 'pending']);
        }

        return back()->with('success', 'Akses voucher ' . $voucher->code . ' dicabut. Perangkat dikembalikan ke status menunggu persetujuan.');
    }

    /**
     * Hapus semua voucher yang sudah kedaluwarsa (status expired)
     */
    public function purgeExpired(Request $request)
    {
        $deleted = Voucher::expired()->delete();
        return back()->with('success', $deleted . ' voucher kedaluwarsa berhasil dihapus.');
    }

    /**
     * Halaman login Captive Portal (diakses klien tanpa sesi admin)
     * GET /hotspot/login?mac=AA:BB:CC:DD:EE:FF
     */
    public function showLogin(Request $request)
    {
        $rawMac = trim((string) $request->input('mac', ''));
        $mac = $rawMac !== '' ? Device::normalize(str_replace('-', ':', $rawMac)) : null;

        $warning = null;
        $activeVoucher = null;

        if (!$mac) {
            $warning = 'Alamat MAC perangkat tidak terdeteksi oleh portal. Silakan masukkan kode voucher dengan cermat atau hubungi administrator jaringan.';
        } else {
            $activeVoucher = Voucher::where('mac_address', $mac)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->first();

            if ($activeVoucher) {
                return redirect()->route('portal.success', ['mac' => $mac]);
            }
        }

        $node = Node::where('access_mode', 'allowlist')->first() ?? Node::first();
        $ssid = $node ? $node->name . ' (ESP-Router)' : 'ESP-Router';

        return view('portal.login', compact('mac', 'warning', 'activeVoucher', 'ssid'));
    }

    /**
     * Proses login Captive Portal
     * POST /hotspot/login
     */
    public function processLogin(Request $request)
    {
        $rawMac = trim((string) ($request->input('mac_address') ?? $request->input('mac') ?? ''));
        if ($rawMac !== '') {
            $request->merge([
                'mac_address' => Device::normalize(str_replace('-', ':', $rawMac)),
            ]);
        }

        $validated = $request->validate([
            'code'        => 'required|string|max:16',
            'mac_address' => ['required', 'string', 'max:17', 'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $mac  = Device::normalize($validated['mac_address']);

        $voucher = Voucher::where('code', $code)->first();

        if (!$voucher) {
            return redirect()->route('portal.login', ['mac' => $mac])
                ->withInput()
                ->withErrors(['code' => 'Kode voucher tidak ditemukan.']);
        }

        if ($voucher->status === 'expired' || $voucher->isExpired()) {
            $voucher->update(['status' => 'expired']);
            return redirect()->route('portal.login', ['mac' => $mac])
                ->withInput()
                ->withErrors(['code' => 'Masa aktif voucher sudah habis.']);
        }

        // Cek apakah perangkat MAC ini terlihat di node lain selain node pemilik voucher
        if ($voucher->node_id !== null) {
            $otherNodeDevice = Device::where('mac', $mac)
                ->where('node_id', '!=', $voucher->node_id)
                ->orderByDesc('last_seen_at')
                ->first();

            $targetNodeDevice = Device::where('mac', $mac)
                ->where('node_id', $voucher->node_id)
                ->first();

            if ($otherNodeDevice && (!$targetNodeDevice || $otherNodeDevice->last_seen_at > $targetNodeDevice->last_seen_at)) {
                $ownerNodeName = $voucher->node?->name ?? "Node #{$voucher->node_id}";
                return redirect()->route('portal.login', ['mac' => $mac])
                    ->withInput()
                    ->withErrors(['code' => "Voucher ini hanya berlaku di lokasi {$ownerNodeName}."]);
            }
        }

        $node = $voucher->node_id
            ? Node::find($voucher->node_id)
            : (Node::where('access_mode', 'allowlist')->first() ?? Node::first());

        if ($voucher->status === 'active') {
            if ($voucher->mac_address !== $mac) {
                return redirect()->route('portal.login', ['mac' => $mac])
                    ->withInput()
                    ->withErrors(['code' => 'Voucher sedang digunakan oleh perangkat lain.']);
            }
        } else {
            $voucher->update([
                'mac_address'  => $mac,
                'node_id'      => $voucher->node_id ?? $node?->id,
                'activated_at' => now(),
                'expires_at'   => now()->addMinutes($voucher->duration_minutes),
                'status'       => 'active',
            ]);
        }

        // Hanya izinkan perangkat pada node pemilik voucher (bukan ke semua node)
        if ($node) {
            Device::updateOrCreate(
                ['node_id' => $node->id, 'mac' => $mac],
                ['status' => 'allowed', 'last_seen_at' => now()]
            );
        }

        return redirect()->route('portal.success', [
            'mac'        => $mac,
            'code'       => $voucher->code,
            'expires_at' => $voucher->expires_at,
        ]);
    }

    /**
     * Halaman sukses Captive Portal (dibuka setelah voucher terverifikasi)
     * GET /hotspot/success?mac=...
     */
    public function showSuccess(Request $request)
    {
        $rawMac = trim((string) $request->input('mac', ''));
        $mac = $rawMac !== '' ? Device::normalize(str_replace('-', ':', $rawMac)) : null;

        $voucher = null;
        $remainingSeconds = 0;

        if ($mac) {
            $voucher = Voucher::where('mac_address', $mac)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->first();

            if ($voucher) {
                $remainingSeconds = max(0, now()->diffInSeconds($voucher->expires_at, false));
            }
        }

        return view('portal.success', compact('mac', 'voucher', 'remainingSeconds'));
    }
}
