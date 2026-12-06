<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('wifi_waves', function (Blueprint $table) {
            $table->integer('deauth_pps')->default(0)->after('pps');
            $table->integer('beacon_pps')->default(0)->after('deauth_pps');
        });
    }

    public function down(): void
    {
        Schema::table('wifi_waves', function (Blueprint $table) {
            $table->dropColumn(['deauth_pps', 'beacon_pps']);
        });
    }
};
