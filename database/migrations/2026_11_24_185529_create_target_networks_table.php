<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('target_networks', function (Blueprint $table) {
            $table->id();
            $table->string('ssid');
            $table->string('bssid');
            $table->integer('channel')->default(6);
            $table->integer('rssi')->default(-50);
            $table->string('security')->default('WPA2-PSK');
            $table->boolean('is_target')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_networks');
    }
};
