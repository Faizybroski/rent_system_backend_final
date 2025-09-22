<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\LeasingData;
use Illuminate\Http\JsonResponse;
use App\Models\RealtyListing;
use App\Models\Tenant;
use App\Models\UnitRent;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    public function getStats()
    {
        return response()->json([
            'units' => Tenant::count(),
            'buildings' => Tenant::where('mls', "!=", "")->count(),
            'weekly_leasing' => LeasingData::where('leasing_status', 'leasing')
                ->whereRaw("STR_TO_DATE(LeaseSignDate, '%m/%d/%Y') BETWEEN ? AND ?", [
                    Carbon::now()->subDays(7)->format('Y-m-d'),
                    Carbon::now()->format('Y-m-d'),
                ])
                ->count(),
            'monthly_leasing' => LeasingData::where('leasing_status', 'leasing')
                ->whereRaw("STR_TO_DATE(LeaseSignDate, '%m/%d/%Y') BETWEEN ? AND ?", [
                    Carbon::now()->subDays(30)->format('Y-m-d'),
                    Carbon::now()->format('Y-m-d'),
                ])
                ->count(),
        ]);
    }
    public function getDaysOnMarket(Request $request)
    {
        $agentsFilter = $request->input('agents', []);

        $baseQuery = Tenant::query();

        if (!empty($agentsFilter)) {
            $baseQuery->whereIn('leasing_agent', $agentsFilter);
        }

        $agents = $baseQuery->select('leasing_agent')->distinct()->pluck('leasing_agent');

        $result = [];

        foreach ($agents as $agent) {
            $agentQuery = Tenant::query()->where('leasing_agent', $agent);

            $categories = [
                'Future' => (clone $agentQuery)->where('dom', 0)->count(),
                '30 Days' => (clone $agentQuery)->whereBetween('dom', [1, 30])->count(),
                '60 Days' => (clone $agentQuery)->whereBetween('dom', [31, 60])->count(),
                '90 Days' => (clone $agentQuery)->whereBetween('dom', [61, 90])->count(),
                '90+ Days' => (clone $agentQuery)->where('dom', '>', 90)->count(),
            ];

            $result[] = [
                'agent' => $agent,
                'data' => $categories,
            ];
        }

        return response()->json($result);
    }

    public function getPortfolioAverage()
    {
        $data = LeasingData::join('brokerages', 'leasing_data.ShortName', '=', 'brokerages.short_name')
            ->selectRaw("
            MONTH(STR_TO_DATE(leasing_data.LeaseSignDate, '%m/%d/%Y')) as month,
            brokerages.name as brokerage_name,
            COUNT(*) as total
        ")
            ->where('leasing_data.leasing_status', 'leasing')
            ->whereNotNull('leasing_data.LeaseSignDate')
            ->where('leasing_data.LeaseSignDate', '!=', '')
            ->groupBy('month', 'brokerage_name')
            ->orderBy('month')
            ->get()
            ->groupBy('month')
            ->map(function ($rows, $month) {
                $monthInt = (int) $month;
                $monthName = date('M', mktime(0, 0, 0, $monthInt, 1));
                $rowData = ['month' => $monthName];
                $totalSum = 0;
                $brokerCount = count($rows);
                foreach ($rows as $row) {
                    $rowData[$row->brokerage_name] = $row->total;
                    $totalSum += $row->total;
                }
                $rowData['Total'] = $totalSum;
                $rowData['AveragePerBroker'] = $brokerCount > 0 ? round($totalSum / $brokerCount, 2) : 0;
                return $rowData;
            })
            ->values();

        return response()->json($data);
    }




    public function getUnitsLeased()
    {
        $data = LeasingData::selectRaw("
            MONTH(STR_TO_DATE(LeaseSignDate, '%m/%d/%Y')) as month,
            LeasingAgent,
            COUNT(*) as total
        ")
            ->where('leasing_status', 'leasing')
            ->whereNotNull('LeaseSignDate')
            ->where('LeaseSignDate', '!=', '')
            ->groupBy('month', 'LeasingAgent')
            ->orderBy('month')
            ->get()
            ->groupBy('month')
            ->map(function ($monthGroup, $month) {
                $row = ['month' => date('M', mktime(0, 0, 0, $month, 1))];
                foreach ($monthGroup as $g) {
                    $row[$g->LeasingAgent] = $g->total;
                }
                $row['Total'] = collect($monthGroup)->sum('total');
                return $row;
            })
            ->values();
        return response()->json($data);
    }

    public function getAboveBelowRent()
    {
        $data = DB::table('leasing_data as l')
            ->leftJoin('tenants as t', 't.short_name', '=', 'l.ShortName')
            ->leftJoin('tenant_histories as th', 'th.short_name', '=', 'l.ShortName')
            ->leftJoin('market_rents as m', 'm.tenant_id', '=', DB::raw('COALESCE(t.id, th.id)'))
            ->select(
                DB::raw("COALESCE(NULLIF(l.LeasingAgent, ''), 'Unallocated') as brokerage"),
                DB::raw('SUM(CASE WHEN l.Rent > m.amount THEN 1 ELSE 0 END) as above'),
                DB::raw('SUM(CASE WHEN l.Rent <= m.amount THEN 1 ELSE 0 END) as below')
            )
            ->groupBy('brokerage')
            ->get()
            ->map(function ($row) {
                return [
                    'brokerage' => $row->brokerage,
                    'above' => (int) $row->above,
                    'below' => (int) $row->below,
                ];
            });

        return response()->json($data);
    }

    public function getAllocatedUnits()
    {
        $data = Tenant::select(
            DB::raw("COALESCE(NULLIF(leasing_agent, ''), 'Unallocated') as name"),
            DB::raw('COUNT(*) as units')
        )
            ->groupBy('name')
            ->get()
            ->map(function ($row) {
                return [
                    'name' => $row->name,
                    'units' => (int)$row->units,
                ];
            });

        return response()->json($data);
    }


    public function getPerformanceDOM()
    {
        $brokerageDOM = Tenant::with('brokerage')
            ->whereNotNull('mls_dom')
            ->get()
            ->groupBy(fn($item) => $item->brokerage->name ?? 'Unallocated')
            ->map(fn($group, $brokerage) => [
                'brokerage' => $brokerage,
                'dom' => round($group->map(fn($x) => (float)$x->mls_dom)->avg(), 1)
            ])
            ->values();
        $agentDOM = Tenant::whereNotNull('mls_dom')
            ->get()
            ->groupBy('leasing_agent')
            ->map(fn($group, $agent) => [
                'agent' => $agent ?? 'Unassigned',
                'dom' => round($group->map(fn($x) => (float)$x->mls_dom)->avg(), 1)
            ])
            ->values();
        return response()->json([
            'brokerageDOM' => $brokerageDOM,
            'agentDOM' => $agentDOM
        ]);
    }

    public function countByLocation(): JsonResponse
    {
        $data = Address::whereNotNull('location')
            ->select('location', DB::raw('COUNT(*) as total'))
            ->groupBy('location')
            ->orderByDesc('total')
            ->get()
            ->map(function ($item) {
                return [
                    'location' => $item->location,
                    'count' => (int) $item->total,
                ];
            });

        return response()->json($data);
    }

    public function countByBedrooms(): JsonResponse
    {
        $categories = [
            '1',
            '2',
            '3',
            '1+Den',
            '1+Media',
            '2+Den',
            '3+Den',
            'Loft',
            'Studio',
        ];

        $data = collect($categories)->map(function ($category) {
            $count = Address::where('beds', $category)->count();

            return [
                'bedrooms' => $category,
                'count' => $count,
            ];
        });

        return response()->json($data);
    }
}
