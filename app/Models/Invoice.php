<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    protected $fillable = [
        'customer_id', 'seller_name', 'vat_number', 'buyer_name', 'buyer_vat', 'items',
        'subtotal', 'vat_amount', 'total', 'issued_at',
        'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getNumberAttribute(): string
    {
        return 'INV-' . str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getTotalInWordsAttribute(): string
    {
        return \App\Services\ArabicMoney::sar($this->total);
    }
}