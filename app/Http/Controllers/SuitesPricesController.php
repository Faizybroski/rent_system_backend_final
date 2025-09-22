<?php

namespace App\Http\Controllers;

use App\Models\Brokerage;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Webklex\IMAP\Facades\Client;

class SuitesPricesController extends Controller
{
    public function fetchAndStoreData()
    {
        $tenants = Tenant::whereNotNull('mls')
            ->where('mls', '!=', '')
            ->latest()
            ->get();
        foreach ($tenants as $tenant) {
            $mlsNumber = $tenant->mls;
            if (!empty($mlsNumber)) {
                try {
                    $response = Http::withHeaders([
                        'X-RapidAPI-Host' => 'realty-in-ca1.p.rapidapi.com',
                        'X-RapidAPI-Key' => env('RAPIDAPI_KEY'),
                    ])->get('https://realty-in-ca1.p.rapidapi.com/properties/list-by-mls', [
                        'CultureId' => 1,
                        'ReferenceNumber' => $mlsNumber
                    ]);
                    if ($response->successful()) {
                        $json = $response->json();
                        $result = $json['Results'][0] ?? null;
                        if ($result) {
                            $brokerage = $result['Individual'][0]['Organization'];
                            Brokerage::updateOrCreate([
                                'short_name' => $tenant->short_name,
                                'mls_number' => $tenant->mls,
                                'organization_id' => $brokerage['OrganizationID'],
                            ], [
                                'name'        => $brokerage['Name'] ?? null,
                                'logo'        => $brokerage['Logo'] ?? null,
                                'address'     => $brokerage['Address']['AddressText'] ?? null,
                                'phone'       => $brokerage['Phones'][0]['AreaCode'] . '-' . $brokerage['Phones'][0]['PhoneNumber'] ?? null,
                                'fax'         => $brokerage['Phones'][1]['AreaCode'] . '-' . $brokerage['Phones'][1]['PhoneNumber'] ?? null,
                                'website'     => $brokerage['Websites'][0]['Website'] ?? null,
                                'designation' => $brokerage['Designation'] ?? null
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    return response()->json([
                        "sucess"=>false,
                        "message"=>"MLS lookup failed for $mlsNumber: " . $e->getMessage(),
                    ]);
                }
            }
        }
    }
}
