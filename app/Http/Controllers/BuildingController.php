<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\TenantHistory;
use Illuminate\Http\Request;

class BuildingController extends Controller
{
    public function index(Request $request)
    {
        $pageSize = $request->get('pagesize', 20);
        $orderBy = $request->get('orderby', 'id ASC');
        [$field, $direction] = explode(' ', $orderBy . ' ASC') + [null, 'asc'];
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $query = Tenant::with(['address', 'unitRent', 'marketRent', 'brokerage'])
            ->select([
                'id',
                'short_name',
                'leasing_agent',
                'leasing_out',
                'move_in_date',
                'mra_agent',
                'client_experience_specialist',
                'client_experience_representative',
                // 'client_experience_representative_2',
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
                'rent_sf',
                'mls_rent',
                'mls_dom',
                'mls',
                'show_on_mls_date',
                'details_url'
            ]);

        $simpleFilters = [
            'short_name',
            'leasing_agent',
            'leasing_out',
            'move_in_date',
            'mra_agent',
            'client_experience_specialist',
            'client_experience_representative',
            // 'client_experience_representative_2',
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
            'rent_sf',
            'mls_rent',
            'mls_dom',
            'mls',
            'show_on_mls_date'
        ];

        foreach ($simpleFilters as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, 'like', '%' . $request->$filter . '%');
            }
        }

        $addressFilters = [
            'address' => 'full_address',
            'location' => 'location',
            'property' => 'property',
            'bedrooms' => 'beds',
            'bathrooms' => 'baths',
            'sqft' => 'sf',
            'suite_status' => 'suite',
            'onsite_property_manager' => 'onsite_property_management',
            'balcony' => 'balcony'
        ];

        foreach ($addressFilters as $requestField => $addressColumn) {
            if ($request->filled($requestField)) {
                $value = $request->$requestField;
                $query->whereHas('address', function ($q) use ($addressColumn, $value) {
                    $q->where($addressColumn, 'like', "%$value%");
                });
            }
        }

        if ($request->filled('amount')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('unitRent', function ($sub) use ($request) {
                    $sub->where('amount', 'like', '%' . $request->amount . '%');
                })->orWhereHas('marketRent', function ($sub) use ($request) {
                    $sub->where('amount', 'like', '%' . $request->amount . '%');
                });
            });
        }

        if ($request->filled('as_of_date')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('unitRent', function ($sub) use ($request) {
                    $sub->whereDate('effective_date', $request->as_of_date);
                })->orWhereHas('marketRent', function ($sub) use ($request) {
                    $sub->whereDate('effective_date', $request->as_of_date);
                });
            });
        }

        if ($request->filled('availability_days')) {
            $today = now();
            switch ($request->availability_days) {
                case 'future_0_15':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->format('Y-m-d'),
                        $today->copy()->addDays(15)->format('Y-m-d')
                    ]);
                    break;
                case 'future_16_30':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->copy()->addDays(16)->format('Y-m-d'),
                        $today->copy()->addDays(30)->format('Y-m-d')
                    ]);
                    break;
                case 'future_31_60':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->copy()->addDays(31)->format('Y-m-d'),
                        $today->copy()->addDays(60)->format('Y-m-d')
                    ]);
                    break;
                case 'future_61_plus':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') > ?", [
                        $today->copy()->addDays(60)->format('Y-m-d')
                    ]);
                    break;
                case 'past_0_30':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->copy()->subDays(30)->format('Y-m-d'),
                        $today->format('Y-m-d')
                    ]);
                    break;
                case 'past_31_60':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->copy()->subDays(60)->format('Y-m-d'),
                        $today->copy()->subDays(31)->format('Y-m-d')
                    ]);
                    break;
                case 'past_61_plus':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') < ?", [
                        $today->copy()->subDays(60)->format('Y-m-d')
                    ]);
                    break;
            }
        }



        $query->orderByRaw("
        CASE
            WHEN mls IS NOT NULL AND mls != '' AND details_url IS NOT NULL AND details_url != '' THEN 0
            ELSE 1
        END
    ");

        $query->orderBy($field, $direction);

        $tenants = $query->paginate($pageSize);

        return response()->json([
            'data' => $tenants->items(),
            'total' => $tenants->total(),
            'current_page' => $tenants->currentPage()
        ]);
    }
    public function buildingHistories(Request $request)
    {
        $pageSize = $request->get('pagesize', 20);
        $orderBy = $request->get('orderby', 'id ASC');
        [$field, $direction] = explode(' ', $orderBy . ' ASC') + [null, 'asc'];
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $query = TenantHistory::with(['address', 'unitRent', 'marketRent', 'brokerage'])
            ->select([
                'id',
                'short_name',
                'leasing_agent',
                'leasing_out',
                'move_in_date',
                'mra_agent',
                'client_experience_specialist',
                'client_experience_representative',
                // 'client_experience_representative_2',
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
                'rent_sf',
                'mls_rent',
                'mls_dom',
                'mls',
                'show_on_mls_date',
                'details_url'
            ]);

        $simpleFilters = [
            'short_name',
            'leasing_agent',
            'leasing_out',
            'move_in_date',
            'mra_agent',
            'client_experience_specialist',
            'client_experience_representative',
            // 'client_experience_representative_2',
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
            'rent_sf',
            'mls_rent',
            'mls_dom',
            'mls',
            'show_on_mls_date'
        ];

        foreach ($simpleFilters as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, 'like', '%' . $request->$filter . '%');
            }
        }

        $addressFilters = [
            'address' => 'full_address',
            'location' => 'location',
            'property' => 'property',
            'bedrooms' => 'beds',
            'bathrooms' => 'baths',
            'sqft' => 'sf',
            'suite_status' => 'suite',
            'onsite_property_manager' => 'onsite_property_management',
            'balcony' => 'balcony'
        ];

        foreach ($addressFilters as $requestField => $addressColumn) {
            if ($request->filled($requestField)) {
                $value = $request->$requestField;
                $query->whereHas('address', function ($q) use ($addressColumn, $value) {
                    $q->where($addressColumn, 'like', "%$value%");
                });
            }
        }

        if ($request->filled('amount')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('unitRent', function ($sub) use ($request) {
                    $sub->where('amount', 'like', '%' . $request->amount . '%');
                })->orWhereHas('marketRent', function ($sub) use ($request) {
                    $sub->where('amount', 'like', '%' . $request->amount . '%');
                });
            });
        }

        if ($request->filled('as_of_date')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('unitRent', function ($sub) use ($request) {
                    $sub->whereDate('effective_date', $request->as_of_date);
                })->orWhereHas('marketRent', function ($sub) use ($request) {
                    $sub->whereDate('effective_date', $request->as_of_date);
                });
            });
        }

        if ($request->filled('availability_days')) {
            $today = now();
            switch ($request->availability_days) {
                case 'future_0_15':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->format('Y-m-d'),
                        $today->copy()->addDays(15)->format('Y-m-d')
                    ]);
                    break;
                case 'future_16_30':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->copy()->addDays(16)->format('Y-m-d'),
                        $today->copy()->addDays(30)->format('Y-m-d')
                    ]);
                    break;
                case 'future_31_60':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->copy()->addDays(31)->format('Y-m-d'),
                        $today->copy()->addDays(60)->format('Y-m-d')
                    ]);
                    break;
                case 'future_61_plus':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') > ?", [
                        $today->copy()->addDays(60)->format('Y-m-d')
                    ]);
                    break;
                case 'past_0_30':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->copy()->subDays(30)->format('Y-m-d'),
                        $today->format('Y-m-d')
                    ]);
                    break;
                case 'past_31_60':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') BETWEEN ? AND ?", [
                        $today->copy()->subDays(60)->format('Y-m-d'),
                        $today->copy()->subDays(31)->format('Y-m-d')
                    ]);
                    break;
                case 'past_61_plus':
                    $query->whereRaw("STR_TO_DATE(availability, '%m/%d/%Y') < ?", [
                        $today->copy()->subDays(60)->format('Y-m-d')
                    ]);
                    break;
            }
        }



        $query->orderByRaw("
        CASE
            WHEN mls IS NOT NULL AND mls != '' AND details_url IS NOT NULL AND details_url != '' THEN 0
            ELSE 1
        END
    ");

        $query->orderBy($field, $direction);

        $tenants = $query->paginate($pageSize);

        return response()->json([
            'data' => $tenants->items(),
            'total' => $tenants->total(),
            'current_page' => $tenants->currentPage()
        ]);
    }
}
