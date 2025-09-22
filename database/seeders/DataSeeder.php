<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;
use App\Models\Address;
use App\Models\Brokerage;
use App\Models\MarketRent;
use App\Models\MlsPriceChange;
use App\Models\UnitRent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DataSeeder extends Seeder
{
    public function run(): void
    {
        // User::create([
        //     'username'           => 'ldashboard',
        //     'name'               => 'l Dashboard',
        //     'email'              => 'admin@gmail.com',
        //     'password'           => Hash::make('Abcde123456'),
        //     'email_verified_at'  => Carbon::now(),
        //     'role'               => 'admin'
        // ]);

        // $files = [
        //     public_path('data/1.csv'),
        //     public_path('data/2.csv'),
        //     public_path('data/3.csv'),
        //     public_path('data/4.csv'),
        //     public_path('data/5.csv'),
        //     public_path('data/6.csv'),
        //     public_path('data/7.csv'),
        //     public_path('data/8.csv'),
        //     public_path('data/9.csv'),
        //     public_path('data/10.csv'),
        //     public_path('data/11.csv'),
        //     public_path('data/12.csv'),
        //     public_path('data/13.csv'),
        //     public_path('data/14.csv'),
        //     public_path('data/15.csv'),
        //     public_path('data/16.csv'),
        //     public_path('data/17.csv'),
        //     public_path('data/18.csv'),
        //     public_path('data/19.csv'),
        //     public_path('data/20.csv'),
        //     public_path('data/21.csv'),
        //     public_path('data/22.csv'),
        // ];

        // foreach ($files as $path) {
        //     if (!file_exists($path)) {
        //         continue;
        //     }

        //     $data = array_map('str_getcsv', file($path));
        //     $defaultEmail = 'itsme.shaharyar@gmail.com';

        //     $headers = array_map(fn($header) => trim($header), array_shift($data));

        //     if (!in_array('Client Experience Email', $headers)) {
        //         $headers[] = 'Client Experience Email';
        //         foreach ($data as &$row) {
        //             $row[] = $defaultEmail;
        //         }
        //         unset($row);
        //     }

        //     foreach ($data as $row) {
        //         if (empty(array_filter($row))) {
        //             continue;
        //         }

        //         if (count($headers) !== count($row)) {
        //             continue;
        //         }
        //         $row = array_map('trim', $row);
        //         $row = array_combine($headers, $row);

        //         $mlsNumber = $row['MLS'] ?? '';
        //         $realtorUrl = null;
        //         $realtorRent = null;
        //         $rentPerSF = null;

        //         if (!empty($mlsNumber)) {
        //             try {
        //                 $response = Http::withHeaders([
        //                     'X-RapidAPI-Host' => 'realty-in-ca1.p.rapidapi.com',
        //                     'X-RapidAPI-Key' => env('RAPIDAPI_KEY'),
        //                 ])->get('https://realty-in-ca1.p.rapidapi.com/properties/list-by-mls', [
        //                     'CultureId' => 1,
        //                     'ReferenceNumber' => $mlsNumber
        //                 ]);

        //                 if ($response->successful()) {
        //                     $json = $response->json();
        //                     $result = $json['Results'][0] ?? null;
        //                     if ($result) {
        //                         $relativeUrl = $result['RelativeDetailsURL'] ?? null;
        //                         $realtorUrl = $relativeUrl ? 'https://www.realtor.ca' . $relativeUrl : null;
        //                         $realtorRent = $result['Property']['LeaseRentUnformattedValue'] ?? null;
        //                         $floorArea = $result['Building']['FloorAreaMeasurements'][0]['AreaUnformatted'] ?? null;
        //                         if ($realtorRent && $floorArea) {
        //                             preg_match('/\d+/', $floorArea, $matches);
        //                             $sf = isset($matches[0]) ? (int)$matches[0] : null;
        //                             if ($sf && $sf > 0) {
        //                                 $rentPerSF = round($realtorRent / $sf, 2);
        //                             }
        //                         }
        //                     }
        //                 }
        //             } catch (\Exception $e) {
        //                 Log::error("MLS lookup failed for $mlsNumber: " . $e->getMessage());
        //             }
        //         }

        //         $tenant = Tenant::updateOrCreate(
        //             ['short_name' => $row['ShortName'] ?? null],
        //             [
        //                 'leasing_out' => $row['Lease Out'] ?? null,
        //                 'leasing_agent' => $row['Leasing Agent'] ?? null,
        //                 'move_in_date' => $row['Move In Date'] ?? null,
        //                 'vacate_date' => $row['Vacate Date'] ?? null,
        //                 'mra_agent' => $row['MRA Agent'] ?? null,
        //                 'client_experience_specialist' => $row['Client Experience Specilaist'] ?? null,
        //                 'dom' => $row['DOM'] ?? null,
        //                 'availability' => $row['Availability'] ?? null,
        //                 'ecc' => $row['ECC'] ?? null,
        //                 'parking_1' => $row['Parking 1'] ?? null,
        //                 'parking_2' => $row['Parking 2'] ?? null,
        //                 'locker_1' => $row['Locker 1'] ?? null,
        //                 'locker_2' => $row['Locker 2'] ?? null,
        //                 'a_list_comment' => $row['A List Comment'] ?? null,
        //                 'utilities' => $row['Utilities'] ?? null,
        //                 'utilities_providers' => $row['Utilities Providers'] ?? null,
        //                 'client_experience_representative' => $row['Client Experience Representative'] ?? null,
        //                 'rent_sf' => !empty($rentPerSF) ? $rentPerSF : ($row['Rent /SF'] ?? null),
        //                 'mls_rent' => $realtorRent ?? ($row['MLS Rent'] ?? null),
        //                 'mls_dom' => $row['MLS DOM'] ?? null,
        //                 'mls' => $mlsNumber,
        //                 'show_on_mls_date' => $row['Show on MLS date'] ?? null,
        //                 'suite_status' => $row['Suite Status'] ?? null,
        //                 'beds' => $row['Beds'] ?? null,
        //                 'baths' => $row['Baths'] ?? null,
        //                 'sf' => $row['SF'] ?? null,
        //                 'details_url' => $realtorUrl,
        //             ]
        //         );

        //         Address::updateOrCreate(
        //             ['tenant_id' => $tenant->id],
        //             [
        //                 'tenant_id' => $tenant->id,
        //                 'location' => $row['Location'] ?? null,
        //                 'property' => $row['Property'] ?? null,
        //                 'full_address' => $row['Address'] ?? null,
        //                 'suite' => $row['Suite'] ?? null,
        //                 'beds' => $row['Beds'] ?? null,
        //                 'baths' => $row['Baths'] ?? null,
        //                 'sf' => $row['SF'] ?? null,
        //                 'parking_locker' => $row['Parking/Locker'] ?? null,
        //                 'balcony' => $row['Balcony'] ?? null,
        //                 'onsite_property_management' => $row['On-Site Property Management Office'] ?? null,
        //             ]
        //         );

        //         MarketRent::updateOrCreate(
        //             [
        //                 'tenant_id' => $tenant->id,
        //             ],
        //             [
        //                 'effective_date' => $row['As of Dates'],
        //                 'amount' => !empty($realtorRent) ? $realtorRent : ($row['Market Rent Amounts'] ?? null),
        //             ]
        //         );

        //         UnitRent::updateOrCreate(
        //             [
        //                 'tenant_id' => $tenant->id,
        //             ],
        //             [
        //                 'effective_date' => $row['As of Dates'],
        //                 'amount' => !empty($realtorRent) ? $realtorRent : ($row['Market Rent Amounts'] ?? null),
        //             ]
        //         );
        //         $clientEmail = $row['Client Experience Email'] ?? null;
        //         if (!empty($mlsNumber) && !empty($realtorRent)) {
        //             $storedRecord = MlsPriceChange::where('mls_number', $mlsNumber)->first();
        //             $currentRent = floatval($realtorRent);
        //             if (!$storedRecord) {
        //                 MlsPriceChange::create([
        //                     'mls_number' => $mlsNumber,
        //                     'address' => $row['Address'] ?? null,
        //                     'old_rent' => 0,
        //                     'new_rent' => $currentRent,
        //                     'listing_url' => $realtorUrl,
        //                     'changed_at' => now(),
        //                 ]);
        //             } else {
        //                 $storedRent = $storedRecord->new_rent ?? 0;
        //                 if ($storedRent > 0 && $currentRent > 0 && $storedRent != $currentRent) {
        //                     MlsPriceChange::updateOrCreate(
        //                         ['mls_number' => $mlsNumber],
        //                         [
        //                             'address' => $row['Address'] ?? null,
        //                             'old_rent' => $storedRent,
        //                             'new_rent' => $currentRent,
        //                             'listing_url' => $realtorUrl,
        //                             'changed_at' => now(),
        //                         ]
        //                     );
        //                     if (filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
        //                         Mail::to($clientEmail)->send(new RentPriceChanged($mlsNumber, $storedRent, $currentRent, $realtorUrl));
        //                     }
        //                 }
        //             }
        //         }
        //     }
        // }
        // $tenants = Tenant::whereNotNull('mls')
        //     ->where('mls', '!=', '')
        //     ->latest()
        //     ->get();
        // foreach ($tenants as $tenant) {
        //     $mlsNumber = $tenant->mls;
        //     if (!empty($mlsNumber)) {
        //         try {
        //             $response = Http::withHeaders([
        //                 'X-RapidAPI-Host' => 'realty-in-ca1.p.rapidapi.com',
        //                 'X-RapidAPI-Key' => env('RAPIDAPI_KEY'),
        //             ])->get('https://realty-in-ca1.p.rapidapi.com/properties/list-by-mls', [
        //                 'CultureId' => 1,
        //                 'ReferenceNumber' => $mlsNumber
        //             ]);
        //             if ($response->successful()) {
        //                 $json = $response->json();
        //                 $result = $json['Results'][0] ?? null;
        //                 if ($result) {
        //                     $brokerage = $result['Individual'][0]['Organization'];
        //                     Brokerage::updateOrCreate([
        //                         'short_name' => $tenant->short_name,
        //                         'mls_number' => $tenant->mls,
        //                         'organization_id' => $brokerage['OrganizationID'],
        //                     ], [
        //                         'name'        => $brokerage['Name'] ?? null,
        //                         'logo'        => $brokerage['Logo'] ?? null,
        //                         'address'     => $brokerage['Address']['AddressText'] ?? null,
        //                         'phone'       => $brokerage['Phones'][0]['AreaCode'] . '-' . $brokerage['Phones'][0]['PhoneNumber'] ?? null,
        //                         'fax'         => $brokerage['Phones'][1]['AreaCode'] . '-' . $brokerage['Phones'][1]['PhoneNumber'] ?? null,
        //                         'website'     => $brokerage['Websites'][0]['Website'] ?? null,
        //                         'designation' => $brokerage['Designation'] ?? null
        //                     ]);
        //                 }
        //             }
        //         } catch (\Exception $e) {
        //         }
        //     }
        // }
    }
}
