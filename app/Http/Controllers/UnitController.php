<?php

namespace App\Http\Controllers;

use App\Models\UnitRent;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        $pageSize = $request->get('pagesize', 20);
        $orderBy = $request->get('orderby', 'id ASC');
        [$field, $direction] = explode(' ', $orderBy . ' ASC') + [null, 'asc'];
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $query = UnitRent::with('tenant');
        if ($request->filled('amount')) {
            $query->where('amount', 'like', '%' . $request->amount . '%');
        }
        if ($request->filled('effective_date')) {
            $query->whereDate('effective_date', $request->effective_date);
        }
        if ($request->filled('tenant_name')) {
            $query->whereHas('tenant', function ($q) use ($request) {
                $q->where('short_name', 'like', '%' . $request->tenant_name . '%');
            });
        }
        if ($request->filled('leasing_agent')) {
            $query->whereHas('tenant', function ($q) use ($request) {
                $q->where('leasing_agent', 'like', '%' . $request->leasing_agent . '%');
            });
        }
        $units = $query->orderBy($field, $direction)->paginate($pageSize);
        return response()->json([
            'data' => $units->items(),
            'total' => $units->total(),
            'current_page' => $units->currentPage()
        ]);
    }
}
