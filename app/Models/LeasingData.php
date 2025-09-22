<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeasingData extends Model
{
    protected $table = 'leasing_data';

    protected $fillable = [
        'ShortName',
        'MoveInDate',
        'MARAgent',
        'ClientExperienceSpecialist',
        'LeasingAgent',
        'Location',
        'Property',
        'Address',
        'Suite',
        'Beds',
        'Baths',
        'SF',
        'ParkingLocker',
        'Balcony',
        'Rent',
        'RentPerSF',
        'VacateDate',
        'Availability',
        'ShowOnMLSDate',
        'SuiteStatus',
        'ECC',
        'Parking1',
        'Parking2',
        'Locker1',
        'Locker2',
        'AListComment',
        'leasing_status',
        'date_uploaded',
        'availability_days',
        'last_increment_date',
        'LeaseSignDate',
        'leasing_rep_1',
        'leasing_rep_2',
    ];
}
