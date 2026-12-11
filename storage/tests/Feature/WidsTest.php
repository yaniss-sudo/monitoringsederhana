<?php

namespace Tests\Feature;

use App\Models\Incident;
use App\Models\Node;
use App\Models\SecurityLog;
use App\Models\User;
use App\Models\WifiWave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WidsTest extends TestCase
{
    use RefreshDatabase;

    private function makeNode(string $name = 'Node Uji'): array
    {
        [$plain, $hash] = Node::newToken();
        $node = new Node(['name' => $name]);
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

    private function sample(array $over = []): array
    {
        return $over + ['wave' => 1.1, 'threshold' => 3.87, 'detected' => false, 'pps' => 100,
            'gateway_rtt' => 5, 'packet_loss' => 0, 'deauth_pps' => 0, 'attacker_mac' => 'NONE'];
    }

    private function log(Node $n, string $cat, ?string $mac = 'AA:BB:CC:DD:EE:01'): SecurityLog
    {
        return SecurityLog::create(['node_id' => $n->id, 'category' => $cat, 'severity' => 'CRITICAL',
            'metric_value' => 'x', 'source_mac' => $mac, 'details' => 'uji', 'status' => 'OPEN']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(); // jangan pernah menghubungi Telegram saat tes
    }

    public function test_ingest_tanpa_token_ditolak(): void
    {
        $this->postJson('/api/wifi-sensing', $this->sample())->assertStatus(401);
    }

    public function test_ingest_token_salah_ditolak(): void
    {
        $this->withToken('wids_salah')->postJson('/api/wifi-sensing', $this->sample())->assertStatus(401);
    }

    public function test_ingest_valid_tersimpan_di_node_pengirim(): void
    {
        [$node, $token] = $this->makeNode();

        $this->withToken($token)->postJson('/api/wifi-sensing', $this->sample())
            ->assertOk()->assertJson(['status' => 'ok']);

        $this->assertSame(1, WifiWave::where('node_id', $node->id)->count());
    }

    public function test_mac_tidak_valid_ditolak_422_dan_tidak_tersimpan(): void
    {
        [, $token] = $this->makeNode();

        $this->withToken($token)->postJson('/api/wifi-sensing',
            $this->sample(['attacker_mac' => '<script>alert(1)</script>']))->assertStatus(422);

        $this->assertSame(0, WifiWave::count());
    }

    public function test_node_nonaktif_ditolak(): void
    {
        [$node, $token] = $this->makeNode();
        $node->update(['is_active' => false]);

        $this->withToken($token)->postJson('/api/wifi-sensing', $this->sample())->assertStatus(401);
    }

    public function test_deauth_tinggi_membuat_log_critical(): void
    {
        [$node, $token] = $this->makeNode();

        $this->withToken($token)->postJson('/api/wifi-sensing',
            $this->sample(['deauth_pps' => 80, 'attacker_mac' => 'DE:AD:BE:EF:00:01']))->assertOk();

        $this->assertDatabaseHas('security_logs', ['node_id' => $node->id, 'category' => 'DEAUTH_FLOOD', 'severity' => 'CRITICAL']);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/logs')->assertRedirect('/login');
    }

    public function test_viewer_tidak_boleh_hapus_log_admin_boleh(): void
    {
        [$node] = $this->makeNode();
        $log = $this->log($node, 'CSI_MOTION', null);

        $this->actingAs($this->makeUser('viewer'))->delete("/logs/{$log->id}")->assertStatus(403);
        $this->assertDatabaseHas('security_logs', ['id' => $log->id]);

        $this->actingAs($this->makeUser('admin'))->delete("/logs/{$log->id}")->assertRedirect();
        $this->assertDatabaseMissing('security_logs', ['id' => $log->id]);
    }

    public function test_serangan_sama_di_dua_node_jadi_satu_insiden(): void
    {
        [$a] = $this->makeNode('A');
        [$b] = $this->makeNode('B');

        $this->log($a, 'DEAUTH_FLOOD');
        $this->log($b, 'DEAUTH_FLOOD');

        $this->assertSame(1, Incident::count());
        $this->assertEqualsCanonicalizing([$a->id, $b->id], Incident::first()->node_ids);
    }

    public function test_gerakan_csi_di_dua_node_bukan_insiden(): void
    {
        [$a] = $this->makeNode('A');
        [$b] = $this->makeNode('B');

        $this->log($a, 'CSI_MOTION', null);
        $this->log($b, 'CSI_MOTION', null);

        $this->assertSame(0, Incident::count());
    }

    public function test_penyerang_berbeda_tidak_digabung(): void
    {
        [$a] = $this->makeNode('A');
        [$b] = $this->makeNode('B');

        $this->log($a, 'DEAUTH_FLOOD', 'AA:AA:AA:AA:AA:01');
        $this->log($b, 'DEAUTH_FLOOD', 'BB:BB:BB:BB:BB:02');

        $this->assertSame(0, Incident::count());
    }
}
