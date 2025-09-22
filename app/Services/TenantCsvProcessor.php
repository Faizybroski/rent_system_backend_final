<?php

namespace App\Services;

use App\Mail\RentPriceChanged;
use App\Models\Tenant;
use App\Models\Address;
use App\Models\Brokerage;
use App\Models\LeasingData;
use App\Models\MarketRent;
use App\Models\MlsPriceChange;
use App\Models\TenantHistory;
use App\Models\UnitRent;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TenantCsvProcessor
{
    public function process(array $fileinfo): void
    {
        $filePath = $fileinfo['file_path'] ?? null;
        $fileType = $fileinfo['file_type'] ?? 'unknown';

        if (!$filePath || !file_exists($filePath)) {
            return;
        }

        if ($fileType === 'suite') {
            DB::transaction(function () use ($filePath) {
                $rows = array_map('str_getcsv', file($filePath));
                $defaultEmail = 'nthomas@delrentals.com';
                $headers = array_map('trim', array_shift($rows));

                if (!in_array('Client Experience Email', $headers, true)) {
                    $headers[] = 'Client Experience Email';
                    foreach ($rows as &$row) {
                        $row[] = $defaultEmail;
                    }
                    unset($row);
                }

                $currentCsvTenants = [];
                foreach ($rows as $row) {
                    if (empty(array_filter($row)) || count($row) !== count($headers)) {
                        continue;
                    }
                    $row = array_map('trim', $row);
                    $rowAssoc = array_combine($headers, $row);
                    $shortName = $rowAssoc['ShortName'] ?? null;
                    if ($shortName) {
                        $currentCsvTenants[] = $shortName;
                    }
                }

                $tenantsToArchive = Tenant::whereNotIn('short_name', $currentCsvTenants)->get();
                foreach ($tenantsToArchive as $tenant) {
                    TenantHistory::updateOrCreate(
                        ['short_name' => $tenant->short_name],
                        [
                            'leasing_out' => $tenant->leasing_out,
                            'leasing_agent' => $tenant->leasing_agent,
                            'move_in_date' => $tenant->move_in_date,
                            'vacate_date' => $tenant->vacate_date,
                            'mra_agent' => $tenant->mra_agent,
                            'client_experience_specialist' => $tenant->client_experience_specialist,
                            'dom' => $tenant->dom,
                            'availability' => $tenant->availability,
                            'ecc' => $tenant->ecc,
                            'parking_1' => $tenant->parking_1,
                            'parking_2' => $tenant->parking_2,
                            'locker_1' => $tenant->locker_1,
                            'locker_2' => $tenant->locker_2,
                            'a_list_comment' => $tenant->a_list_comment,
                            'utilities' => $tenant->utilities,
                            'utilities_providers' => $tenant->utilities_providers,
                            'client_experience_representative' => $tenant->client_experience_representative,
                            'rent_sf' => $tenant->rent_sf,
                            'mls_rent' => $tenant->mls_rent,
                            'mls_dom' => $tenant->mls_dom,
                            'mls' => $tenant->mls,
                            'show_on_mls_date' => $tenant->show_on_mls_date,
                            'suite_status' => $tenant->suite_status,
                            'beds' => $tenant->beds,
                            'baths' => $tenant->baths,
                            'sf' => $tenant->sf,
                            'details_url' => $tenant->details_url,
                        ]
                    );
                    $tenant->delete();
                }

                foreach ($rows as $row) {
                    if (empty(array_filter($row)) || count($row) !== count($headers)) {
                        continue;
                    }

                    $row = array_map('trim', $row);
                    $row = array_combine($headers, $row);

                    $mlsNumber = $row['MLS'] ?? '';
                    $realtorUrl = null;
                    $realtorRent = null;
                    $rentPerSF = null;
                    $brokerage = null;

                    if ($mlsNumber) {
                        try {
                            $response = Http::withHeaders([
                                'X-RapidAPI-Host' => 'realty-in-ca1.p.rapidapi.com',
                                'X-RapidAPI-Key' => env('RAPIDAPI_KEY'),
                            ])->get('https://realty-in-ca1.p.rapidapi.com/properties/list-by-mls', [
                                'CultureId' => 1,
                                'ReferenceNumber' => $mlsNumber,
                            ]);

                            if ($response->successful()) {
                                $json = $response->json();
                                $result = $json['Results'][0] ?? null;
                                if ($result) {
                                    $brokerage = $result['Individual'][0]['Organization'];
                                    $relativeUrl = $result['RelativeDetailsURL'] ?? null;
                                    $realtorUrl = $relativeUrl ? 'https://www.realtor.ca' . $relativeUrl : null;
                                    $realtorRent = $result['Property']['LeaseRentUnformattedValue'] ?? null;
                                    $floorArea = $result['Building']['FloorAreaMeasurements'][0]['AreaUnformatted'] ?? null;
                                    if ($realtorRent && $floorArea) {
                                        preg_match('/\d+/', $floorArea, $matches);
                                        $sf = isset($matches[0]) ? (int)$matches[0] : null;
                                        if ($sf > 0) {
                                            $rentPerSF = round($realtorRent / $sf, 2);
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            Log::error("MLS lookup failed for {$mlsNumber}: {$e->getMessage()}");
                        }
                    }

                    $tenant = Tenant::updateOrCreate(
                        ['short_name' => $row['ShortName'] ?? null],
                        [
                            'leasing_out' => $row['Lease Out'] ?? null,
                            'leasing_agent' => $row['Leasing Agent'] ?? null,
                            'move_in_date' => $row['Move In Date'] ?? null,
                            'vacate_date' => $row['Vacate Date'] ?? null,
                            'mra_agent' => $row['MAR Agent'] ?? null,
                            'client_experience_specialist' => $row['Client Experience Specialist'] ?? null,
                            'dom' => $row['DOM'] ?? null,
                            'availability' => $row['Availability'] ?? null,
                            'ecc' => $row['ECC'] ?? null,
                            'parking_1' => $row['Parking 1'] ?? null,
                            'parking_2' => $row['Parking 2'] ?? null,
                            'locker_1' => $row['Locker 1'] ?? null,
                            'locker_2' => $row['Locker 2'] ?? null,
                            'a_list_comment' => $row['A List Comment'] ?? null,
                            'utilities' => $row['Utilities'] ?? null,
                            'utilities_providers' => $row['Utilities Providers'] ?? null,
                            'client_experience_representative' => $row['Client Experience Representative'] ?? null,
                            'rent_sf' => $rentPerSF ?: ($row['Rent /SF'] ?? null),
                            'mls_rent' => $realtorRent ?: ($row['MLS Rent'] ?? null),
                            'mls_dom' => $row['MLS DOM'] ?? null,
                            'mls' => $mlsNumber,
                            'show_on_mls_date' => $row['Show on MLS date'] ?? null,
                            'suite_status' => $row['Suite Status'] ?? null,
                            'beds' => $row['Beds'] ?? null,
                            'baths' => $row['Baths'] ?? null,
                            'sf' => $row['SF'] ?? null,
                            'details_url' => $realtorUrl,
                        ]
                    );

                    if (!empty($brokerage) && !empty($tenant)) {
                        $organizationId = $brokerage['OrganizationID'] ?? null;
                        $name = $brokerage['Name'] ?? null;
                        $logo = $brokerage['Logo'] ?? null;
                        $address = $brokerage['Address']['AddressText'] ?? null;
                        $phone = null;
                        if (!empty($brokerage['Phones'][0]['AreaCode']) && !empty($brokerage['Phones'][0]['PhoneNumber'])) {
                            $phone = $brokerage['Phones'][0]['AreaCode'] . '-' . $brokerage['Phones'][0]['PhoneNumber'];
                        }
                        $fax = null;
                        if (!empty($brokerage['Phones'][1]['AreaCode']) && !empty($brokerage['Phones'][1]['PhoneNumber'])) {
                            $fax = $brokerage['Phones'][1]['AreaCode'] . '-' . $brokerage['Phones'][1]['PhoneNumber'];
                        }
                        $website = $brokerage['Websites'][0]['Website'] ?? null;
                        $designation = $brokerage['Designation'] ?? null;

                        Brokerage::updateOrCreate(
                            [
                                'short_name' => $tenant->short_name,
                                'mls_number' => $tenant->mls,
                                'organization_id' => $organizationId,
                            ],
                            [
                                'name' => $name,
                                'logo' => $logo,
                                'address' => $address,
                                'phone' => $phone,
                                'fax' => $fax,
                                'website' => $website,
                                'designation' => $designation,
                            ]
                        );
                    }

                    Address::updateOrCreate(
                        ['tenant_id' => $tenant->id],
                        [
                            'location' => $row['Location'] ?? null,
                            'property' => $row['Property'] ?? null,
                            'full_address' => $row['Address'] ?? null,
                            'suite' => $row['Suite'] ?? null,
                            'beds' => $row['Beds'] ?? null,
                            'baths' => $row['Baths'] ?? null,
                            'sf' => $row['SF'] ?? null,
                            'parking_locker' => $row['Parking/Locker'] ?? null,
                            'balcony' => $row['Balcony'] ?? null,
                            'onsite_property_management' => $row['On‑Site Property Management Office'] ?? null,
                        ]
                    );

                    MarketRent::updateOrCreate(
                        ['tenant_id' => $tenant->id],
                        [
                            'effective_date' => $row['As of Dates'] ?? null,
                            'amount' => $realtorRent ?: ($row['Market Rent Amounts'] ?? null),
                        ]
                    );

                    UnitRent::updateOrCreate(
                        ['tenant_id' => $tenant->id],
                        [
                            'effective_date' => $row['As of Dates'] ?? null,
                            'amount' => $realtorRent ?: ($row['Market Rent Amounts'] ?? null),
                        ]
                    );

                    $clientEmail = $row['CEX Email'] ?? null;

                    if ($mlsNumber && $realtorRent) {
                        $currentRent = (float) $realtorRent;
                        $record = MlsPriceChange::where('mls_number', $mlsNumber)->first();

                        if (!$record) {
                            MlsPriceChange::create([
                                'mls_number' => $mlsNumber,
                                'address' => $row['Address'] ?? null,
                                'old_rent' => 0,
                                'new_rent' => $currentRent,
                                'listing_url' => $realtorUrl,
                                'changed_at' => now(),
                            ]);
                        } else {
                            $storedRent = $record->new_rent ?? 0;
                            if ($storedRent > 0 && $currentRent > 0 && $storedRent != $currentRent) {
                                MlsPriceChange::updateOrCreate(
                                    ['mls_number' => $mlsNumber],
                                    [
                                        'address' => $row['Address'] ?? null,
                                        'old_rent' => $storedRent,
                                        'new_rent' => $currentRent,
                                        'listing_url' => $realtorUrl,
                                        'changed_at' => now(),
                                    ]
                                );

                                if (filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
                                    Mail::to($clientEmail)->send(
                                        new RentPriceChanged($mlsNumber, $storedRent, $currentRent, $realtorUrl)
                                    );
                                }
                            }
                        }
                    }
                }
            });
        } elseif ($fileType === 'lease') {
            $data = array_map('str_getcsv', file($filePath));
            $headers = array_map('trim', array_shift($data));
            $todayShortNames = [];

            foreach ($data as $row) {
                if (empty(array_filter($row)) || count($row) !== count($headers)) {
                    continue;
                }

                $row = array_map('trim', $row);
                $rowData = array_combine($headers, $row);

                $shortName = $rowData['ShortName'] ?? null;
                $todayShortNames[] = $shortName;

                $entry = LeasingData::updateOrCreate(
                    ['ShortName' => $shortName],
                    [
                        'MoveInDate' => isset($rowData['Move In Date']) ? Carbon::parse($rowData['Move In Date'])->toDateString() : null,
                        'MARAgent' => $rowData['MAR Agent'] ?? null,
                        'ClientExperienceSpecialist' => $rowData['Client Experience Specialist'] ?? null,
                        'LeasingAgent' => $rowData['Brokerage'] ?? null,
                        'Location' => $rowData['Location'] ?? null,
                        'Property' => $rowData['Property'] ?? null,
                        'Address' => $rowData['Address'] ?? null,
                        'Suite' => $rowData['Suite'] ?? null,
                        'Beds' => $rowData['Beds'] ?? null,
                        'Baths' => $rowData['Baths'] ?? null,
                        'SF' => $rowData['SF'] ?? null,
                        'ParkingLocker' => $rowData['Parking/Locker'] ?? null,
                        'Balcony' => $rowData['Balcony'] ?? null,
                        'Rent' => $rowData['Rent'] ?? null,
                        'RentPerSF' => $rowData['Rent /SF'] ?? null,
                        'VacateDate' => isset($rowData['Vacate Date']) ? Carbon::parse($rowData['Vacate Date'])->toDateString() : null,
                        'Availability' => isset($rowData['Availability']) ? Carbon::parse($rowData['Availability'])->toDateString() : null,
                        'ShowOnMLSDate' => isset($rowData['Show on MLS date']) ? Carbon::parse($rowData['Show on MLS date'])->toDateString() : null,
                        'SuiteStatus' => $rowData['Suite Status'] ?? null,
                        'ECC' => $rowData['ECC'] ?? null,
                        'Parking1' => $rowData['Parking 1'] ?? null,
                        'Parking2' => $rowData['Parking 2'] ?? null,
                        'Locker1' => $rowData['Locker 1'] ?? null,
                        'Locker2' => $rowData['Locker 2'] ?? null,
                        'AListComment' => $rowData['A List Comment'] ?? null,
                        'leasing_status' => 'leasing',
                        'date_uploaded' => Carbon::now()->toDateString(),
                        'LeaseSignDate' => $rowData['LeaseSignDate'] ?? null,
                        'leasing_rep_1' => $rowData['Leasing Rep 1'] ?? null,
                        'leasing_rep_2' => $rowData['Leasing Rep 2'] ?? null,
                    ]
                );
            }

            $today = Carbon::now()->toDateString();

            LeasingData::whereIn('ShortName', $todayShortNames)
                ->where('leasing_status', 'leasing')
                ->where(function ($q) use ($today) {
                    $q->whereNull('last_increment_date')
                        ->orWhere('last_increment_date', '<>', $today);
                })
                ->update([
                    'availability_days' => DB::raw('availability_days + 1'),
                    'last_increment_date' => $today,
                ]);

            LeasingData::whereNotIn('ShortName', $todayShortNames)
                ->where('leasing_status', 'leasing')
                ->update(['leasing_status' => 'rented']);
        }
    }
}
