<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RealtyListing extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id',
        'type',
        'mls_number',
        'address',
        'city',
        'province',
        'postal_code',
        'price',
        'property_type',
        'bedrooms',
        'bathrooms',
        'parking_spaces',
        'status',
        'photo_url',
        'public_remarks',
        'listing_url',
        'raw_data'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'parking_spaces' => 'integer',
        'raw_data' => 'array'
    ];
}
