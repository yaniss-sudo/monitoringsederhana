<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('node_id')->index();
            $table->string('mac', 17);
            $table->string('name', 100)->nullable();
            $table->string('status', 10)->default('pending'); // pending | allowed | blocked
            $table->boolean('connected')->default(false);
            $table->smallInteger('rssi')->nullable();
            $table->unsignedInteger('deny_count')->default(0);
            $table->unsignedInteger('connect_count')->default(0);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['node_id', 'mac']);
        });

        Schema::table('nodes', function (Blueprint $table) {
            // open/blocklist = semua boleh kecuali yang diblokir | allowlist = hanya yang disetujui
            $table->string('access_mode', 10)->default('open');
            $table->unsignedTinyInteger('max_clients')->default(4);
        });
    }

    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn(['access_mode', 'max_clients']);
        });
        Schema::dropIfExists('devices');
    }
};
