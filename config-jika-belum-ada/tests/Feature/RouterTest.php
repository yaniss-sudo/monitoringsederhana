<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Node;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouterTest extends TestCase
{
    use RefreshDatabase;

    private function makeNode(string $mode = 'open'): array
    {
        [$plain, $hash] = Node::newToken();
        $node = new Node(['name' => 'Node Router', 'access_mode' => $mode]);
        $node->token_hash = $hash;
        $node->save();

        return [$node, $plain];
    }

    private function makeUser(string $role): User
    {
        $u = new User();
        $u->forceFill(['name' => $role, 'email' => "$role@uji.test", 'password' => 'rahasia123', 'role' => $role])->save();

        return $u;
    }

    private function auth(string $token): array
    {
        return ['Authorization' => "Bearer $token"];
    }

    public function test_policy_dan_laporan_wajib_token(): void
    {
        $this->getJson('/api/node/policy')->assertStatus(401);
        $this->postJson('/api/node/clients', [])->assertStatus(401);
    }

    public function test_policy_memuat_mode_izin_dan_blokir(): void
    {
        [$node, $tok] = $this->makeNode('allowlist');
        Device::create(['node_id' => $node->id, 'mac' => 'AA:BB:CC:DD:EE:01', 'status' => 'allowed']);
        Device::create(['node_id' => $node->id, 'mac' => 'AA:BB:CC:DD:EE:02', 'status' => 'blocked']);
        Device::create(['node_id' => $node->id, 'mac' => 'AA:BB:CC:DD:EE:03', 'status' => 'pending']);

        $body = $this->withHeaders($this->auth($tok))->get('/api/node/policy')->assertOk()->getContent();

        $this->assertStringContainsString('M|allowlist|4', $body);
        $this->assertStringContainsString('A|AA:BB:CC:DD:EE:01', $body);
        $this->assertStringContainsString('B|AA:BB:CC:DD:EE:02', $body);
        $this->assertStringNotContainsString('AA:BB:CC:DD:EE:03', $body);   // pending tidak masuk daftar
    }

    public function test_perangkat_asing_ditolak_tercatat_pending_dan_dilog(): void
    {
        [$node, $tok] = $this->makeNode('allowlist');

        $this->postJson('/api/node/clients', [
            'clients' => [],
            'denied'  => [['m' => 'aa:bb:cc:dd:ee:10', 'n' => 3]],
        ], $this->auth($tok))->assertOk();

        $this->assertDatabaseHas('devices', ['node_id' => $node->id, 'mac' => 'AA:BB:CC:DD:EE:10', 'status' => 'pending', 'deny_count' => 3]);
        $this->assertDatabaseHas('security_logs', ['node_id' => $node->id, 'category' => 'UNKNOWN_DEVICE', 'severity' => 'WARNING']);
    }

    public function test_perangkat_diblokir_mencoba_terhubung_dilog(): void
    {
        [$node, $tok] = $this->makeNode('blocklist');
        Device::create(['node_id' => $node->id, 'mac' => 'AA:BB:CC:DD:EE:20', 'status' => 'blocked']);

        $this->postJson('/api/node/clients', ['denied' => [['m' => 'AA:BB:CC:DD:EE:20', 'n' => 1]]], $this->auth($tok))->assertOk();

        $this->assertDatabaseHas('security_logs', ['node_id' => $node->id, 'category' => 'BLOCKED_ATTEMPT', 'source_mac' => 'AA:BB:CC:DD:EE:20']);
    }

    public function test_klien_terhubung_ditandai_dan_yang_hilang_diputus(): void
    {
        [$node, $tok] = $this->makeNode();

        $this->postJson('/api/node/clients', ['clients' => [['m' => 'AA:BB:CC:DD:EE:30', 'r' => -55]]], $this->auth($tok))->assertOk();
        $this->assertDatabaseHas('devices', ['mac' => 'AA:BB:CC:DD:EE:30', 'connected' => true, 'rssi' => -55]);

        $this->postJson('/api/node/clients', ['clients' => []], $this->auth($tok))->assertOk();
        $this->assertDatabaseHas('devices', ['mac' => 'AA:BB:CC:DD:EE:30', 'connected' => false]);
    }

    public function test_auth_flood_dilog_critical(): void
    {
        [$node, $tok] = $this->makeNode();

        $this->postJson('/api/node/clients', ['auth_pps' => 80, 'auth_mac' => 'DE:AD:BE:EF:00:01'], $this->auth($tok))->assertOk();

        $this->assertDatabaseHas('security_logs', ['node_id' => $node->id, 'category' => 'AUTH_FLOOD', 'severity' => 'CRITICAL', 'source_mac' => 'DE:AD:BE:EF:00:01']);
    }

    public function test_mac_tidak_valid_ditolak(): void
    {
        [, $tok] = $this->makeNode();

        $this->postJson('/api/node/clients', ['denied' => [['m' => '<script>', 'n' => 1]]], $this->auth($tok))->assertStatus(422);
    }

    public function test_viewer_tidak_boleh_mengubah_status_admin_boleh(): void
    {
        [$node] = $this->makeNode();
        $d = Device::create(['node_id' => $node->id, 'mac' => 'AA:BB:CC:DD:EE:40', 'status' => 'pending']);

        $this->actingAs($this->makeUser('viewer'))->patch("/devices/{$d->id}/status/allowed")->assertStatus(403);
        $this->assertDatabaseHas('devices', ['id' => $d->id, 'status' => 'pending']);

        $this->actingAs($this->makeUser('admin'))->patch("/devices/{$d->id}/status/allowed")->assertRedirect();
        $this->assertDatabaseHas('devices', ['id' => $d->id, 'status' => 'allowed']);
    }
}
