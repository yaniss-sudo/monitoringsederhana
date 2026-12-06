<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Server target yang dicek oleh ESP32 (per node)
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('node_id')->index();
            $table->string('name', 100);
            $table->string('host', 253);
            $table->unsignedSmallInteger('port')->nullable();   // null untuk ping ICMP
            $table->string('type', 10)->default('tcp');         // tcp | ping
            $table->boolean('enabled')->default(true);
            $table->string('status', 10)->default('UNKNOWN');   // UNKNOWN | UP | DOWN
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->float('last_latency_ms')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();
        });

        // Riwayat hasil cek (dipangkas otomatis)
        Schema::create('server_checks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('server_id')->index();
            $table->unsignedBigInteger('node_id')->index();
            $table->boolean('ok');
            $table->float('latency_ms')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // Insiden terkorelasi: beberapa node melihat kejadian yang sama
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('category', 40);
            $table->string('severity', 10)->default('CRITICAL');
            $table->string('source', 32)->nullable();
            $table->text('node_ids');                           // JSON array id node
            $table->unsignedInteger('event_count')->default(1);
            $table->string('status', 12)->default('OPEN');      // OPEN | RESOLVED
            $table->timestamp('first_event_at')->nullable();
            $table->timestamp('last_event_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'last_event_at']);
        });

        Schema::table('security_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('incident_id')->nullable()->index();
        });

        Schema::table('nodes', function (Blueprint $table) {
            $table->float('map_x')->nullable();                 // posisi di denah, persen 0-100
            $table->float('map_y')->nullable();
            $table->boolean('offline_notified')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('nodes', function (Blueprint $table) {
            $table->dropColumn(['map_x', 'map_y', 'offline_notified']);
        });
        Schema::table('security_logs', function (Blueprint $table) {
            $table->dropIndex(['incident_id']);
            $table->dropColumn('incident_id');
        });
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('server_checks');
        Schema::dropIfExists('servers');
    }
};
