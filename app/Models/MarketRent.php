<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketRent extends Model
{
    protected $fillable = [
        'tenant_id',
        'amount',
        'effective_date'
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}

