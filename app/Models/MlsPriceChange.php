<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MlsPriceChange extends Model
{
    use HasFactory;
    protected $fillable = [
        'mls_number',
        'address',
        'old_rent',
        'new_rent',
        'listing_url',
        'changed_at',
    ];
}
