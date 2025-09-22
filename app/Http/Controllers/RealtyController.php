<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use App\Models\RealtyListing;
use Illuminate\Http\Request;

set_time_limit(0);
ini_set('memory_limit', '-1');
ini_set('max_execution_time', '0');
class RealtyController extends Controller
{
    public function index(Request $request)
    {
        $pageSize = $request->get('pagesize', 20);
        $orderBy = $request->get('orderby', 'id ASC');
        [$field, $direction] = explode(' ', $orderBy . ' ASC') + [null, 'asc'];
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $query = RealtyListing::query();
        if ($request->filled('id')) {
            $query->where('listing_id', 'like', '%' . $request->id . '%');
        }
        if ($request->filled('price')) {
            $query->where('price', 'like', '%' . $request->price . '%');
        }
        if ($request->filled('city')) {
            $query->where('city', 'like', '%' . $request->city . '%');
        }
        if ($request->filled('province')) {
            $query->where('province', 'like', '%' . $request->province . '%');
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('bedrooms')) {
            $query->where('bedrooms', $request->bedrooms);
        }
        if ($request->filled('bathrooms')) {
            $query->where('bathrooms', $request->bathrooms);
        }
        $listings = $query->orderBy($field, $direction)->paginate($pageSize);
        return response()->json([
            'data' => $listings->items(),
            'total' => $listings->total(),
            'current_page' => $listings->currentPage()
        ]);
    }

    public function fetchAndStoreListings()
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '0');

        $types = [
            'residential' => 'https://realty-in-ca1.p.rapidapi.com/properties/list-residential',
            'commercial'  => 'https://realty-in-ca1.p.rapidapi.com/properties/list-commercial'
        ];

        foreach ($types as $type => $url) {
            for ($page = 1; $page <= 1; $page++) {
                $response = Http::withHeaders([
                    'X-RapidAPI-Host' => 'realty-in-ca1.p.rapidapi.com',
                    'X-RapidAPI-Key' => env('RAPIDAPI_KEY'),
                ])->get($url, [
                    'CultureId' => 1,
                    'ApplicationId' => 1,
                    'RecordsPerPage' => 500000,
                    'Page' => $page,
                    'PropertySearchTypeId' => 1,
                    'TransactionTypeId' => 2,
                    'StoreyRange' => '0-0',
                    'BedRange' => '0-0',
                    'BathRange' => '0-0',
                    'LongitudeMin' => -79.639319,
                    'LongitudeMax' => -79.115219,
                    'LatitudeMin' => 43.581024,
                    'LatitudeMax' => 43.855457,
                    'SortOrder' => 'A',
                    'SortBy' => '1',
                    'viewState' => 'm',
                    'Longitude' => -79.3832,
                    'Latitude' => 43.6532
                ]);

                $data = $response->json();
                if (empty($data['Results'])) {
                    break;
                }

                foreach ($data['Results'] as $listing) {
                    $listingId = $listing['Id'] ?? null;
                    if ($listingId && !RealtyListing::where('listing_id', $listingId)->exists()) {
                        $bedrooms = isset($listing['Building']['Bedrooms'])
                            ? self::parseBedroomCount($listing['Building']['Bedrooms'])
                            : null;
                        $listing_url = isset($listing['RelativeDetailsURL'])
                            ? "https://www.realtor.ca" . $listing['RelativeDetailsURL']
                            : null;

                        RealtyListing::create([
                            'listing_id'     => $listingId,
                            'type'           => $type,
                            'mls_number'     => $listing['MlsNumber'] ?? null,
                            'address'        => $listing['Property']['Address']['AddressText'] ?? null,
                            'city'           => $listing['Property']['Address']['City'] ?? null,
                            'province'       => $listing['ProvinceName'] ?? null,
                            'postal_code'    => $listing['PostalCode'] ?? null,
                            'price'          => $listing['Property']['PriceUnformattedValue'] ?? null,
                            'property_type'  => $listing['Property']['Type'] ?? null,
                            'bedrooms'       => $bedrooms,
                            'bathrooms'      => $listing['Building']['BathroomTotal'] ?? null,
                            'parking_spaces' => $listing['Property']['ParkingSpaceTotal'] ?? null,
                            'status'         => $listing['StatusId'] ?? null,
                            'photo_url'      => $listing['Property']['Photo'][0]['HighResPath'] ?? null,
                            'public_remarks' => $listing['PublicRemarks'] ?? null,
                            'listing_url'    => $listing_url,
                        ]);
                    }
                }

                sleep(1); // optional: prevent API rate limits
            }
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Listings fetched (up to 5 pages each for residential and commercial).',
        ]);
    }



    private static function parseBedroomCount($value)
    {
        if (is_numeric($value)) {
            return (int) $value;
        }

        preg_match_all('/\d+/', $value, $matches);
        return array_sum($matches[0]);
    }
}
