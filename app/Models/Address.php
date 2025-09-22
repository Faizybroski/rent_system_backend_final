<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        "tenant_id",
        "location",
        "property",
        "full_address",
        "suite",
        "beds",
        "baths",
        "sf",
        "parking_locker",
        "balcony",
        "onsite_property_management",
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
