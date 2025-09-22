<?php

namespace App\Http\Controllers;

use App\Models\LeasingData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LeasingDataController extends Controller
{
    public function fetchAndStoreData()
    {
        $files = [
            public_path('leasing_csvs/2.csv'),
        ];

        $inserted = 0;
        $updated = 0;
        $rented = 0;

        foreach ($files as $path) {
            if (!file_exists($path)) {
                continue;
            }

            $data = array_map('str_getcsv', file($path));
            $headers = array_map('trim', array_shift($data));

            $todayShortNames = [];

            foreach ($data as $row) {
                if (empty(array_filter($row))) {
                    continue;
                }
                if (count($headers) !== count($row)) {
                    continue;
                }

                $row = array_map('trim', $row);
                $rowData = array_combine($headers, $row);
                $todayShortNames[] = $rowData['ShortName'];

                $record = LeasingData::updateOrCreate(
                    ['ShortName' => $rowData['ShortName'] ?? null],
                    [
                        'MoveInDate' => !empty($rowData['Move In Date']) ? date('Y-m-d', strtotime($rowData['Move In Date'])) : null,
                        'MARAgent' => $rowData['MAR Agent'] ?? null,
                        'ClientExperienceSpecialist' => $rowData['Client Experience Specialist'] ?? null,
                        'LeasingAgent' => $rowData['Leasing Agent'] ?? null,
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
                        'VacateDate' => !empty($rowData['Vacate Date']) ? date('Y-m-d', strtotime($rowData['Vacate Date'])) : null,
                        'Availability' => !empty($rowData['Availability']) ? date('Y-m-d', strtotime($rowData['Availability'])) : null,
                        'ShowOnMLSDate' => !empty($rowData['Show on MLS date']) ? date('Y-m-d', strtotime($rowData['Show on MLS date'])) : null,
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
                    ]
                );

                $record->wasRecentlyCreated ? $inserted++ : $updated++;
            }
            $today = now()->addDay()->toDateString();
            LeasingData::whereIn('ShortName', $todayShortNames)
                ->where('leasing_status', 'leasing')
                ->where(function ($query) use ($today) {
                    $query->whereNull('last_increment_date')
                        ->orWhere('last_increment_date', '<>', $today);
                })
                ->update([
                    'availability_days' => DB::raw('availability_days + 1'),
                    'last_increment_date' => $today
                ]);
            LeasingData::whereNotIn('ShortName', $todayShortNames)
                ->where('leasing_status', 'leasing')
                ->update([
                    'leasing_status' => 'rented'
                ]);
            $rented = LeasingData::where('leasing_status', 'rented')->count();
        }

        return response()->json([
            'status' => 'success',
            'inserted' => $inserted,
            'updated' => $updated,
            'rented' => $rented,
            'message' => 'CSV processed successfully'
        ]);
    }
    public function leasing(Request $request)
    {
        $query = LeasingData::query()->where('leasing_status', 'leasing');

        foreach ($request->all() as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            if ($field === 'orderby') {
                if (str_contains($value, ' ')) {
                    [$column, $direction] = explode(' ', $value);
                    $query->orderBy($column, $direction);
                } else {
                    $query->orderBy($value);
                }
            } elseif ($field === 'pagesize' || $field === 'page') {
                continue;
            } else {
                $query->where($field, 'like', '%' . $value . '%');
            }
        }

        $records = $query->paginate($request->get('pagesize', 20));
        $data = collect($records->items())->map(function ($item) {
            $leaseSignDate = $item->LeaseSignDate ? \Carbon\Carbon::parse($item->LeaseSignDate) : null;
            $availabilityDate = $item->Availability ? \Carbon\Carbon::parse($item->Availability) : null;
            $mlsDom = null;
            if ($leaseSignDate && $availabilityDate) {
                $mlsDom = $leaseSignDate->diffInDays($availabilityDate);
            }
            return array_merge($item->toArray(), [
                'MLSDom' => $mlsDom
            ]);
        });
       return response()->json([
        'data' => $data,
        'total' => $records->total(),
        'current_page' => $records->currentPage()
    ]);
    }

    public function rented(Request $request)
    {
        $query = LeasingData::query()->where('leasing_status', 'rented');

        foreach ($request->all() as $field => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            if ($field === 'orderby') {
                if (str_contains($value, ' ')) {
                    [$column, $direction] = explode(' ', $value);
                    $query->orderBy($column, $direction);
                } else {
                    $query->orderBy($value);
                }
            } elseif ($field === 'pagesize' || $field === 'page') {
                continue;
            } else {
                $query->where($field, 'like', '%' . $value . '%');
            }
        }

        $records = $query->paginate($request->get('pagesize', 20));

        return response()->json([
            'data' => $records->items(),
            'total' => $records->total(),
            'current_page' => $records->currentPage()
        ]);
    }
}
