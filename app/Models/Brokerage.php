<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brokerage extends Model
{
    use HasFactory;
    protected $fillable = [
        'short_name',
        'mls_number',
        'organization_id',
        'name',
        'logo',
        'address',
        'phone',
        'fax',
        'website',
        'designation',
    ];
}
