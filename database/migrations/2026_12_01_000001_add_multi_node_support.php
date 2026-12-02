<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $scoped = ['wifi_waves', 'security_logs', 'configurations'];

    public function up(): void
    {
        Schema::create('nodes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('location', 150)->nullable();
            $table->string('token_hash', 64)->unique(); // sha256 dari token; token asli tidak disimpan
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamps();
        });

        foreach ($this->scoped as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('node_id')->nullable()->index();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('viewer'); // admin | viewer
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        foreach ($this->scoped as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['node_id']);
                $table->dropColumn('node_id');
            });
        }

        Schema::dropIfExists('nodes');
    }
};
