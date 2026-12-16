<?php

namespace App\Http\Controllers;

use App\Models\Cashier;
use App\Models\Node;
use App\Models\ShopAdmin;
use App\Models\ShopInvoice;
use App\Models\Voucher;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ShopApiController extends Controller
{
    public function nodes(): JsonResponse
    {
        $nodes = Node::where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name', 'location'])
            ->map(fn (Node $n) => [
                'code' => (string) $n->id,
                'name' => $n->location ? "{$n->name} ({$n->location})" : $n->name,
            ])
            ->values();

        return response()->json($nodes);
    }

    /**
     * Memverifikasi kredensial Admin Pengelola wids-shop yang dibuat oleh Admin Master WIDS.
     */
    public function loginShopAdmin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $admin = ShopAdmin::where('email', strtolower(trim($data['email'])))->first();

        if (!$admin) {
            return response()->json(['message' => 'Bukan akun Admin Pengelola Toko.'], 404);
        }

        if (!Hash::check($data['password'], $admin->password)) {
            return response()->json(['message' => 'Email atau kata sandi Admin Toko salah.'], 401);
        }

        if (!$admin->is_active) {
            return response()->json(['message' => 'Akun Admin Pengelola Toko Anda telah dinonaktifkan oleh Admin Master WIDS.'], 403);
        }

        return response()->json([
            'admin' => [
                'name'  => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
            ],
        ]);
    }

    /**
     * Menerima & menyimpan pendaftaran mitra kasir baru dari wids-shop.
     */
    public function syncCashier(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:120'],
            'email'            => ['required', 'email', 'max:150'],
            'nik'              => ['nullable', 'string', 'max:32'],
            'phone'            => ['nullable', 'string', 'max:32'],
            'address'          => ['nullable', 'string', 'max:500'],
            'ktp_photo_url'    => ['nullable', 'string', 'max:500'],
            'selfie_photo_url' => ['nullable', 'string', 'max:500'],
            'status'           => ['nullable', 'in:pending,active,rejected'],
        ]);

        $email = strtolower(trim($data['email']));
        $existing = Cashier::where('email', $email)->first();

        $attributes = [
            'name'             => $data['name'],
            'nik'              => $data['nik'] ?? null,
            'phone'            => $data['phone'] ?? null,
            'address'          => $data['address'] ?? null,
            'ktp_photo_url'    => $data['ktp_photo_url'] ?? null,
            'selfie_photo_url' => $data['selfie_photo_url'] ?? null,
            'status'           => $data['status'] ?? 'pending',
        ];

        if (!$existing) {
            $attributes['password'] = Hash::make(Str::random(32));
        }

        $cashier = Cashier::updateOrCreate(
            ['email' => $email],
            $attributes
        );

        return response()->json([
            'message' => 'Data kasir berhasil disinkronkan ke WIDS Master.',
            'id'      => $cashier->id,
        ], 201);
    }

    /**
     * Menerima & menyimpan semua salinan nota (grosir kasir maupun ritel pelanggan) ke WIDS Master.
     */
    public function recordInvoice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'invoice_code'   => ['required', 'string', 'max:64'],
            'type'           => ['required', 'in:wholesale,retail'],
            'node_code'      => ['nullable', 'string', 'max:32'],
            'node_name'      => ['nullable', 'string', 'max:120'],
            'cashier_name'   => ['nullable', 'string', 'max:120'],
            'cashier_email'  => ['nullable', 'email', 'max:150'],
            'customer_name'  => ['nullable', 'string', 'max:120'],
            'description'    => ['required', 'string', 'max:255'],
            'voucher_qty'    => ['required', 'integer', 'min:1'],
            'amount'         => ['required', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'proof_url'      => ['nullable', 'string', 'max:500'],
            'issued_at'      => ['nullable', 'date'],
        ]);

        $nodeId = null;
        if (!empty($data['node_code'])) {
            $nodeId = Node::where('id', (int) $data['node_code'])->value('id');
        }

        $invoice = ShopInvoice::updateOrCreate(
            ['invoice_code' => $data['invoice_code']],
            [
                'type'           => $data['type'],
                'node_id'        => $nodeId,
                'node_name'      => $data['node_name'] ?? null,
                'cashier_name'   => $data['cashier_name'] ?? null,
                'cashier_email'  => $data['cashier_email'] ?? null,
                'customer_name'  => $data['customer_name'] ?? null,
                'description'    => $data['description'],
                'voucher_qty'    => $data['voucher_qty'],
                'amount'         => $data['amount'],
                'payment_method' => $data['payment_method'] ?? 'transfer',
                'proof_url'      => $data['proof_url'] ?? null,
                'issued_at'      => $data['issued_at'] ?? now(),
            ]
        );

        return response()->json([
            'message' => 'Nota tercatat di WIDS Master.',
            'id'      => $invoice->id,
        ], 201);
    }

    public function issue(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reference'        => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            'node_code'        => ['nullable', 'string', 'max:32'],
        ]);

        $existing = Voucher::where('external_ref', $data['reference'])->first();
        if ($existing) {
            return response()->json($this->payload($existing), 200);
        }

        $nodeId = null;
        if (!empty($data['node_code'])) {
            $node = Node::where('id', (int) $data['node_code'])
                ->where('is_active', true)
                ->first();

            if (!$node) {
                return response()->json(['message' => 'Node tidak ditemukan atau sedang nonaktif'], 422);
            }

            $nodeId = $node->id;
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
                    'node_id'          => $nodeId,
                    'status'           => 'unused',
                ]);

                return response()->json($this->payload($voucher), 201);
            } catch (QueryException $e) {
                $existing = Voucher::where('external_ref', $data['reference'])->first();
                if ($existing) {
                    return response()->json($this->payload($existing), 200);
                }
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

    private function payload(Voucher $v): array
    {
        $status = $v->status;
        if ($status === 'active' && $v->isExpired()) {
            $status = 'expired';
        }

        $remaining = match ($status) {
            'active'  => max(0, (int) now()->diffInSeconds($v->expires_at, false)),
            'expired' => 0,
            default   => null,
        };

        return [
            'code'              => $v->code,
            'node_id'           => $v->node_id,
            'status'            => $status,
            'duration_minutes'  => (int) $v->duration_minutes,
            'remaining_seconds' => $remaining,
            'expires_at'        => $v->expires_at?->toIso8601String(),
        ];
    }
}
