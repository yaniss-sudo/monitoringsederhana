<?php

namespace Tests\Feature;

use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopApiTest extends TestCase
{
    use RefreshDatabase;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $this->key = str_repeat('k', 40);
        config()->set('wids_shop.api_key', $this->key);
    }

    private function auth(): static
    {
        return $this->withHeader('Authorization', 'Bearer ' . $this->key);
    }

    public function test_tanpa_token_ditolak(): void
    {
        $this->postJson('/api/shop/vouchers', [])->assertStatus(401);
        $this->getJson('/api/shop/vouchers/ABC123')->assertStatus(401);
    }

    public function test_token_salah_ditolak(): void
    {
        $this->withHeader('Authorization', 'Bearer salah')
            ->getJson('/api/shop/vouchers/ABC123')->assertStatus(401);
    }

    public function test_kunci_belum_diatur_menutup_api(): void
    {
        config()->set('wids_shop.api_key', null);
        $this->withHeader('Authorization', 'Bearer apapun')
            ->getJson('/api/shop/vouchers/ABC123')->assertStatus(503);
    }

    public function test_token_node_tidak_bisa_dipakai_untuk_shop_api(): void
    {
        $this->withHeader('Authorization', 'Bearer wids_tokennode')
            ->postJson('/api/shop/vouchers', ['reference' => 'X1', 'duration_minutes' => 60])
            ->assertStatus(401);
    }

    public function test_menerbitkan_voucher_baru(): void
    {
        $res = $this->auth()->postJson('/api/shop/vouchers', [
            'reference' => 'ORDER0001', 'duration_minutes' => 60,
        ])->assertStatus(201)
          ->assertJsonPath('status', 'unused')
          ->assertJsonPath('duration_minutes', 60)
          ->assertJsonPath('remaining_seconds', null);

        $this->assertDatabaseHas('vouchers', [
            'code' => $res->json('code'), 'external_ref' => 'ORDER0001', 'status' => 'unused',
        ]);
    }

    public function test_referensi_sama_mengembalikan_voucher_yang_sama(): void
    {
        $a = $this->auth()->postJson('/api/shop/vouchers', ['reference' => 'ORDER0002', 'duration_minutes' => 60])
            ->assertStatus(201);
        $b = $this->auth()->postJson('/api/shop/vouchers', ['reference' => 'ORDER0002', 'duration_minutes' => 60])
            ->assertStatus(200);

        $this->assertSame($a->json('code'), $b->json('code'));
        $this->assertSame(1, Voucher::where('external_ref', 'ORDER0002')->count());
    }

    public function test_validasi_durasi_dan_referensi(): void
    {
        $this->auth()->postJson('/api/shop/vouchers', ['reference' => 'A1', 'duration_minutes' => 1])
            ->assertStatus(422);
        $this->auth()->postJson('/api/shop/vouchers', ['reference' => 'A1', 'duration_minutes' => 99999])
            ->assertStatus(422);
        $this->auth()->postJson('/api/shop/vouchers', ['reference' => 'a b;', 'duration_minutes' => 60])
            ->assertStatus(422);
        $this->assertSame(0, Voucher::count());
    }

    public function test_status_voucher_aktif_menampilkan_sisa_waktu(): void
    {
        Voucher::create([
            'code' => 'AKTIF1', 'duration_minutes' => 60, 'status' => 'active',
            'mac_address' => 'AA:BB:CC:DD:EE:01',
            'activated_at' => now()->subMinutes(10), 'expires_at' => now()->addMinutes(50),
        ]);

        $res = $this->auth()->getJson('/api/shop/vouchers/aktif1')->assertOk()
            ->assertJsonPath('status', 'active');

        $this->assertGreaterThan(2900, $res->json('remaining_seconds'));
        $this->assertLessThanOrEqual(3000, $res->json('remaining_seconds'));
        $this->assertStringNotContainsString('AA:BB', $res->getContent(), 'MAC tidak boleh bocor');
    }

    public function test_voucher_lewat_waktu_dilaporkan_expired_tanpa_mengubah_database(): void
    {
        // /api/node/policy bergantung pada status 'active' + expires_at lampau untuk mencabut akses perangkat.
        $v = Voucher::create([
            'code' => 'LEWAT1', 'duration_minutes' => 60, 'status' => 'active',
            'activated_at' => now()->subMinutes(90), 'expires_at' => now()->subMinutes(30),
        ]);

        $this->auth()->getJson('/api/shop/vouchers/LEWAT1')->assertOk()
            ->assertJsonPath('status', 'expired')
            ->assertJsonPath('remaining_seconds', 0);

        $this->assertSame('active', $v->fresh()->status);
    }

    public function test_voucher_tidak_ditemukan(): void
    {
        $this->auth()->getJson('/api/shop/vouchers/NOPE99')->assertStatus(404);
    }
}
