<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = [
        'short_name',
        'leasing_out',
        'leasing_agent',
        'move_in_date',
        'vacate_date',
        'mra_agent',
        'client_experience_specialist',
        'dom',
        'availability',
        'ecc',
        'parking_1',
        'parking_2',
        'locker_1',
        'locker_2',
        'a_list_comment',
        'utilities',
        'utilities_providers',
        'client_experience_representative',
        'rent_sf',
        'mls_rent',
        'mls_dom',
        'mls',
        'show_on_mls_date',
        'suite_status',
        'beds',
        'baths',
        'sf',
        'details_url',
    ];

    public function address()
    {
        return $this->hasOne(Address::class);
    }

    public function marketRent()
    {
        return $this->hasOne(MarketRent::class);
    }

    public function unitRent()
    {
        return $this->hasOne(UnitRent::class);
    }
    public function brokerage()
    {
        return $this->belongsTo(Brokerage::class, 'mls', 'mls_number');
    }
    public function brokerages()
    {
        return $this->hasOne(Brokerage::class, 'mls_number', 'mls')
            ->whereColumn('short_name', 'short_name');
    }
}
