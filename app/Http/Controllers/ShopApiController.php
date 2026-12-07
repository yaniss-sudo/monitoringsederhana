<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * API untuk web pelanggan (aplikasi terpisah).
 *  - POST /api/shop/vouchers        menerbitkan 1 voucher (idempoten lewat "reference")
 *  - GET  /api/shop/vouchers/{code} status voucher + sisa waktu (tanpa MAC perangkat)
 */
class ShopApiController extends Controller
{
    public function issue(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reference'        => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
        ]);

        // Idempoten: referensi yang sama (kode pesanan) selalu mengembalikan voucher yang sama.
        $existing = Voucher::where('external_ref', $data['reference'])->first();
        if ($existing) {
            return response()->json($this->payload($existing), 200);
        }

        for ($i = 0; $i < 5; $i++) {
            $code = strtoupper(Str::random(6));

            if (Voucher::where('code', $code)->exists()) {
                continue;
            }

            try {
                $voucher = Voucher::create([
                    'code'             => $code,
                    'external_ref'     => $data['reference'],
                    'duration_minutes' => $data['duration_minutes'],
                    'status'           => 'unused',
                ]);

                return response()->json($this->payload($voucher), 201);
            } catch (QueryException $e) {
                // Balapan: permintaan paralel dengan referensi sama sudah membuatnya.
                $existing = Voucher::where('external_ref', $data['reference'])->first();
                if ($existing) {
                    return response()->json($this->payload($existing), 200);
                }
                // Selain itu: kode bentrok, coba kode lain.
            }
        }

        return response()->json(['message' => 'Gagal membuat kode voucher unik'], 500);
    }

    public function show(string $code): JsonResponse
    {
        $voucher = Voucher::where('code', strtoupper(trim($code)))->first();

        if (!$voucher) {
            return response()->json(['message' => 'Voucher tidak ditemukan'], 404);
        }

        return response()->json($this->payload($voucher));
    }

    /**
     * Sengaja TIDAK mengubah status di database. /api/node/policy yang mencabut akses perangkat
     * mencari voucher berstatus 'active' yang sudah lewat waktu; kalau di sini diubah lebih dulu
     * menjadi 'expired', perangkat itu tidak akan pernah dicabut aksesnya.
     */
    private function payload(Voucher $v): array
    {
        $status = $v->status;
        if ($status === 'active' && $v->isExpired()) {
            $status = 'expired';
        }

        $remaining = match ($status) {
            'active'  => max(0, (int) now()->diffInSeconds($v->expires_at, false)),
            'expired' => 0,
            default   => null, // belum dipakai: waktu belum berjalan
        };

        return [
            'code'              => $v->code,
            'status'            => $status,
            'duration_minutes'  => (int) $v->duration_minutes,
            'remaining_seconds' => $remaining,
            'expires_at'        => $v->expires_at?->toIso8601String(),
        ];
    }
}
