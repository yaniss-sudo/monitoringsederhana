<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopInvoice extends Model
{
    public const TYPE_WHOLESALE = 'wholesale'; // Kasir bayar stok ke Admin wids-shop
    public const TYPE_RETAIL    = 'retail';    // Pelanggan bayar voucher ke Kasir/Toko

    protected $fillable = [
        'invoice_code',
        'type',
        'node_id',
        'node_name',
        'cashier_name',
        'cashier_email',
        'customer_name',
        'description',
        'voucher_qty',
        'amount',
        'payment_method',
        'proof_url',
        'issued_at',
    ];

    protected $casts = [
        'issued_at'   => 'datetime',
        'amount'      => 'integer',
        'voucher_qty' => 'integer',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }
}
