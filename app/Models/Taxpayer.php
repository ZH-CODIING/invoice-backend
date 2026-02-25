<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Taxpayer extends Model
{
    protected $fillable = [
        'vat_registration_number',
        'establishment_name',
        'establishment_name_en',
        'city',
        'street',
        'building_number',
        'postal_code',
        'phone',
        'email',
        'industry_classification_code'
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}