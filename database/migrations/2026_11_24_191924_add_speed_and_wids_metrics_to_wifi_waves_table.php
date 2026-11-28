<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('wifi_waves', function (Blueprint $table) {
            $table->float('gateway_rtt')->default(0)->after('pps');
            $table->float('packet_loss')->default(0)->after('gateway_rtt');
            $table->float('upload_kbps')->default(0)->after('packet_loss');
            $table->integer('probe_pps')->default(0)->after('beacon_pps');
            $table->integer('rogue_ap_count')->default(0)->after('probe_pps');
            $table->string('rogue_bssid')->nullable()->after('rogue_ap_count');
        });
    }

    public function down(): void
    {
        Schema::table('wifi_waves', function (Blueprint $table) {
            $table->dropColumn([
                'gateway_rtt', 'packet_loss', 'upload_kbps',
                'probe_pps', 'rogue_ap_count', 'rogue_bssid',
            ]);
        });
    }
};
