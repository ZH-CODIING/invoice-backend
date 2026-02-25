<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'taxpayer_id',
        'invoice_number',
        'invoice_type',
        'invoice_date',
        'due_date',
        'status',
        'subtotal',
        'vat_amount',
        'total',
        'customer_vat_number',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_city',
        'customer_street',
        'customer_building_number',
        'customer_postal_code',
        'notes',
        'uuid',
        'invoice_hash',
        'qr_code',
        'zatca_response'
    ];

    protected $casts = [
        'invoice_date' => 'datetime',
        'due_date' => 'datetime',
        'zatca_response' => 'json'
    ];

    public function taxpayer(): BelongsTo
    {
        return $this->belongsTo(Taxpayer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}