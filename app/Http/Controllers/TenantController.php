<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Tenant;
use Illuminate\Support\Facades\Validator;

class TenantController extends Controller
{

    public function index(Request $request)
    {
        $query = Tenant::query();
        if ($request->filled('leasing_agent')) {
            $query->where('leasing_agent', 'like', '%' . $request->leasing_agent . '%');
        }
        if ($request->filled('suite_status')) {
            $query->where('suite_status', $request->suite_status);
        }
        if ($request->filled('orderby')) {
            $orderby = $request->get('orderby');
            if (str_contains($orderby, ' ')) {
                [$column, $direction] = explode(' ', $orderby);
                $query->orderBy($column, $direction);
            } else {
                $query->orderBy($orderby);
            }
        } else {
            $query->orderBy('short_name');
        }
        $tenants = $query->paginate($request->get('pagesize', 20));
        return response()->json([
            'data' => $tenants->items(),
            'total' => $tenants->total(),
            'current_page' => $tenants->currentPage()
        ]);
    }

    // 👁️ View one tenant
    public function show($id)
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return response()->json(['message' => 'Tenant not found'], 404);
        }

        return response()->json($tenant);
    }

    // ➕ Add a new tenant
    public function store(Request $request)
    {
        $data = $request->only(['first_name', 'last_name', 'email', 'phone']);

        $validator = Validator::make($data, [
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'email' => 'nullable|email|unique:tenants',
            'phone' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $tenant = Tenant::create($data);

        return response()->json($tenant, 201);
    }
    // ✏️ Update tenant
    public function update(Request $request, $id)
    {
        $tenant = Tenant::find($id);
        if (!$tenant) {
            return response()->json(['message' => 'Tenant not found'], 404);
        }
        $tenant->update($request->only(['first_name', 'last_name', 'email', 'phone']));
        return response()->json(['message' => 'Tenant updated', 'tenant' => $tenant]);
    }
    // ❌ Delete tenant
    public function destroy($id)
    {
        $tenant = Tenant::find($id);
        if (!$tenant) {
            return response()->json(['message' => 'Tenant not found'], 404);
        }
        $tenant->delete();
        return response()->json(['message' => 'Tenant deleted']);
    }
    // 📥 Import tenants from CSV
    public function importCsv(Request $request)
    {
        if (!$request->hasFile('csv')) {
            return response()->json(['message' => 'CSV file is required'], 400);
        }
        $file = $request->file('csv');
        $handle = fopen($file, 'r');
        $header = fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);

            // Check if tenant with email exists
            $existing = Tenant::where('email', $data['email'] ?? null)->first();

            if ($existing) {
                $existing->update($data);
            } else {
                Tenant::create($data);
            }
        }
        fclose($handle);
        return response()->json(['message' => 'CSV imported successfully']);
    }
}
