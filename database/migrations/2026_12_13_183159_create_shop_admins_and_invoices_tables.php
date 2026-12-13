<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Akun Admin Pengelola wids-shop (dibuat oleh Admin Master WIDS)
        Schema::create('shop_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Buku Besar Semua Nota dari wids-shop (Grosir Kasir & Ritel Pelanggan)
        Schema::create('shop_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_code')->unique(); // Kode Nota / Order / Request
            $table->string('type', 30);               // wholesale (Kasir -> Admin Shop) | retail (Pelanggan -> Kasir)
            $table->foreignId('node_id')->nullable()->constrained('nodes')->nullOnDelete();
            $table->string('node_name')->nullable();
            $table->string('cashier_name')->nullable();
            $table->string('cashier_email')->nullable();
            $table->string('customer_name')->nullable(); // Nama Pembeli / Mitra
            $table->string('description');               // Rincian paket & jumlah voucher
            $table->unsignedInteger('voucher_qty')->default(1);
            $table->unsignedBigInteger('amount');        // Nominal Rupiah
            $table->string('payment_method', 30)->default('transfer'); // transfer | cash | gateway
            $table->string('proof_url')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_invoices');
        Schema::dropIfExists('shop_admins');
    }
};
