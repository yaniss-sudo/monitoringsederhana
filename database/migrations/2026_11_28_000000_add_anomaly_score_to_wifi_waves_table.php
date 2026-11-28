<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wifi_waves', function (Blueprint $table) {
            $table->float('anomaly_score')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('wifi_waves', function (Blueprint $table) {
            $table->dropColumn('anomaly_score');
        });
    }
};
