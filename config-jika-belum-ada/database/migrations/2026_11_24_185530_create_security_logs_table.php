<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('security_logs', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // CSI_MOTION, DEAUTH_FLOOD, BEACON_FLOOD, SPEED_TEST
            $table->string('severity'); // INFO, WARNING, CRITICAL
            $table->string('metric_value');
            $table->string('source_mac')->nullable();
            $table->text('details');
            $table->string('status')->default('OPEN'); // OPEN, RESOLVED
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_logs');
    }
};
