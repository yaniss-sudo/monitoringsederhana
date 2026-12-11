<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Node;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherPortalTest extends TestCase
{
    use RefreshDatabase;

    private function makeNode(string $mode = 'allowlist'): array
    {
        [$plain, $hash] = Node::newToken();
        $node = new Node(['name' => 'Node Lab', 'access_mode' => $mode]);
        $node->token_hash = $hash;
        $node->save();

        return [$node, $plain];
    }

    private function makeAdmin(): User
    {
        $u = new User();
        $u->forceFill([
            'name'     => 'Admin',
            'email'    => 'admin@uji.test',
            'password' => 'rahasia123',
            'role'     => 'admin',
        ])->save();

        return $u;
    }

    public function test_klien_bisa_membuka_halaman_login_dan_mengaktifkan_voucher(): void
    {
        [$node, $token] = $this->makeNode('allowlist');
        $voucher = Voucher::create([
            'code'             => 'UJI123',
            'duration_minutes' => 60,
            'status'           => 'unused',
        ]);

        $this->get('/hotspot/login?mac=aa:bb:cc:dd:ee:99')
            ->assertOk()
            ->assertSee('AA:BB:CC:DD:EE:99');

        $this->post('/hotspot/login', [
            'code'        => 'uji123',
            'mac_address' => 'aa:bb:cc:dd:ee:99',
        ])->assertRedirect();

        $this->assertDatabaseHas('vouchers', [
            'id'          => $voucher->id,
            'mac_address' => 'AA:BB:CC:DD:EE:99',
            'status'      => 'active',
        ]);

        $this->assertDatabaseHas('devices', [
            'node_id' => $node->id,
            'mac'     => 'AA:BB:CC:DD:EE:99',
            'status'  => 'allowed',
        ]);

        // Policy untuk ESP32 langsung memuat MAC tersebut
        $policy = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->get('/api/node/policy')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('M|allowlist|4', $policy);
        $this->assertStringContainsString('A|AA:BB:CC:DD:EE:99', $policy);
    }

    public function test_admin_bisa_hapus_semua_voucher_expired(): void
    {
        $admin = $this->makeAdmin();
        Voucher::create(['code' => 'EXP001', 'duration_minutes' => 60, 'status' => 'expired']);
        Voucher::create(['code' => 'NEW001', 'duration_minutes' => 60, 'status' => 'unused']);

        $this->actingAs($admin)
            ->delete('/vouchers/expired')
            ->assertRedirect();

        $this->assertDatabaseMissing('vouchers', ['code' => 'EXP001']);
        $this->assertDatabaseHas('vouchers', ['code' => 'NEW001']);
    }
}
