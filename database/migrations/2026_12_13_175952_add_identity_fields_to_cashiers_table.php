<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashiers', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->after('name');
            $table->text('address')->nullable()->after('phone');
            $table->string('ktp_photo_url')->nullable()->after('address');
            $table->string('selfie_photo_url')->nullable()->after('ktp_photo_url');
        });
    }

    public function down(): void
    {
        Schema::table('cashiers', function (Blueprint $table) {
            $table->dropColumn(['nik', 'address', 'ktp_photo_url', 'selfie_photo_url']);
        });
    }
};
