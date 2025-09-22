<?php

namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\Request;

class AddressController extends Controller
{
   public function index(Request $request)
{
    $pageSize = $request->get('pagesize', 20);
    $orderBy = $request->get('orderby', 'id ASC');
    [$field, $direction] = explode(' ', $orderBy . ' ASC') + [null, 'asc'];
    $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

    $query = Address::query();

    // Fields to allow filtering on
    $filterableFields = [
        'id',
        'location',
        'property',
        'full_address',
        'suite',
        'beds',
        'baths',
        'sf',
        'parking_locker',
        'balcony',
        'onsite_property_management'
    ];

    foreach ($filterableFields as $field) {
        if ($request->filled($field)) {
            if (in_array($field, ['id', 'beds', 'baths', 'sf'])) {
                $query->where($field, $request->get($field));
            } else {
                $query->where($field, 'like', '%' . $request->get($field) . '%');
            }
        }
    }

    $addresses = $query->orderBy($field, $direction)->paginate($pageSize);

    return response()->json([
        'data' => $addresses->items(),
        'total' => $addresses->total(),
        'current_page' => $addresses->currentPage()
    ]);
}

}
