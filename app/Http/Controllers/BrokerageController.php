<?php

namespace App\Http\Controllers;

use App\Models\Brokerage;
use App\Models\Tenant;
use Illuminate\Http\Request;

class BrokerageController extends Controller
{
    public function index(Request $request)
    {
        $tenants = Tenant::whereNotNull('mls')->get();

        $query = Brokerage::where(function ($q) use ($tenants) {
            foreach ($tenants as $tenant) {
                $q->orWhere(function ($subQuery) use ($tenant) {
                    $subQuery->where('mls_number', $tenant->mls)
                        ->where('short_name', $tenant->short_name);
                });
            }
        });
        if ($request->filled('short_name')) {
            $query->where('short_name', 'like', '%' . $request->short_name . '%');
        }

        if ($request->filled('leasing_agent')) {
            $query->where('leasing_agent', 'like', '%' . $request->leasing_agent . '%');
        }

        if ($request->filled('move_in_date')) {
            $query->where('move_in_date', 'like', '%' . $request->move_in_date . '%');
        }

        if ($request->filled('orderby')) {
            [$column, $dir] = explode(' ', $request->orderby);
            $query->orderBy($column, $dir);
        } else {
            $query->orderBy('id', 'desc');
        }

        $perPage = $request->get('pagesize', 20);
        $data = $query->paginate($perPage);

        return response()->json($data);
    }
}
