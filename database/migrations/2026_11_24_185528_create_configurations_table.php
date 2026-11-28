<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('configurations', function (Blueprint $table) {
            $table->id();
            $table->string('profile_name');
            $table->string('server_ip')->default('10.239.38.146:8000');
            $table->string('esp_ip')->default('10.239.38.118');
            $table->string('target_ssid')->default('5G');
            $table->string('target_bssid')->nullable();
            $table->integer('channel')->default(6);
            $table->float('csi_threshold')->default(3.87);
            $table->integer('dos_limit')->default(15);
            $table->integer('sampling_interval')->default(20);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configurations');
    }
};
