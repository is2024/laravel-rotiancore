<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;

class SalesReportController extends Controller
{
    //get daily sales report
    public function getDailySalesReport(Request $request)
    {
        // Validate required parameters
        $request->validate([
            'business_id' => 'required|integer',
            'date' => 'required|date_format:Y-m-d'
        ]);

        $businessId = $request->business_id;
        $date = $request->date;
        
        // Get outlet IDs for the business
        $outletIds = Outlet::where('business_id', $businessId)->pluck('id');
        
        if ($outletIds->isEmpty()) {
            return response()->json([
                'message' => 'No outlets found for this business',
                'data' => []
            ], 404);
        }

        // Get sales data for the specified date
        $sales = Order::whereIn('outlet_id', $outletIds)
                     ->whereDate('created_at', $date)
                     ->get();

        if ($sales->isEmpty()) {
            return response()->json([
                'date' => $date,
                'totalRecipts' => 0,
                'totalSales' => 0,
                'averageSales' => 0,
                'sales' => [],
                'totalCost' => 0,
                'totalPrice' => 0,
                'totalProfit' => 0,
                'productSales' => [],
            ]);
        }

        $totalRecipts = $sales->count();
        $totalSales = $sales->sum('total_price');
        $averageSales = $sales->avg('total_price');

        // Eager load product relation to avoid N+1 problem
        $orderItems = OrderItem::with('product')
                              ->whereIn('order_id', $sales->pluck('id'))
                              ->get();

        // Calculate totals using actual transaction prices from order_items
        $totalPrice = $orderItems->sum('total'); // Use actual total from order_items
        $totalCost = $orderItems->sum(function ($item) {
            return optional($item->product)->cost * $item->quantity;
        });
        $totalProfit = $totalPrice - $totalCost;

        // Group by product_id and calculate sales per product
        $productSales = $orderItems->groupBy('product_id')->map(function ($items, $productId) {
            $product = $items->first()->product;
            $totalQuantity = $items->sum('quantity');
            
            // Use actual transaction totals instead of recalculating
            $totalSales = $items->sum('total');
            $totalCost = $items->sum(function ($item) {
                return optional($item->product)->cost * $item->quantity;
            });
            $profit = $totalSales - $totalCost;

            return [
                'product_id' => $productId,
                'product_name' => optional($product)->name ?? 'Unknown Product',
                'product_sku' => optional($product)->sku ?? '',
                'total_quantity' => $totalQuantity,
                'total_sales' => round($totalSales, 2),
                'total_cost' => round($totalCost, 2),
                'profit' => round($profit, 2),
            ];
        })->values();

        // Filter out products with null product_id and sort by total sales
        $productSales = $productSales->filter(function ($item) {
            return !is_null($item['product_id']);
        })->sortByDesc('total_sales')->values();

        // Return product sales with qty, unit price, total, and profit
        return response()->json([
            'status' => 'success',
            'date' => $date,
            'totalRecipts' => $totalRecipts,
            'totalSales' => round($totalSales, 2),
            'averageSales' => round($averageSales, 2),
            'sales' => $sales,
            'totalCost' => round($totalCost, 2),
            'totalPrice' => round($totalPrice, 2),
            'totalProfit' => round($totalProfit, 2),
            'productSales' => $productSales->map(function ($item) {
                return [
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'product_sku' => $item['product_sku'],
                    'qty' => $item['total_quantity'],
                    'unit_price' => $item['total_quantity'] > 0 ? round($item['total_sales'] / $item['total_quantity'], 2) : 0,
                    'total' => $item['total_sales'],
                    'cost' => $item['total_cost'],
                    'profit' => $item['profit'],
                    'profit_margin' => $item['total_sales'] > 0 ? round(($item['profit'] / $item['total_sales']) * 100, 2) : 0,
                ];
            }),
        ]);
    }

    //get weekly sales report
    public function getWeeklySalesReport(Request $request)
    {
        // Validate required parameters
        $request->validate([
            'business_id' => 'required|integer',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d'
        ]);

        $businessId = $request->business_id;
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        
        // Get outlet IDs for the business
        $outletIds = Outlet::where('business_id', $businessId)->pluck('id');
        
        if ($outletIds->isEmpty()) {
            return response()->json([
                'message' => 'No outlets found for this business',
                'data' => []
            ], 404);
        }

        // Get sales data for the specified date range
        $sales = Order::whereIn('outlet_id', $outletIds)
                     ->whereBetween('created_at', [$startDate, $endDate])
                     ->get();

        if ($sales->isEmpty()) {
            return response()->json([
                'start_date' => $startDate,
                'end_date' => $endDate,
                'totalRecipts' => 0,
                'totalSales' => 0,
                'averageSales' => 0,
                'dailyBreakdown' => [],
                'productSales' => [],
            ]);
        }

        $totalRecipts = $sales->count();
        $totalSales = $sales->sum('total_price');
        $averageSales = $sales->avg('total_price');

        // Group sales by date for daily breakdown
        $dailyBreakdown = $sales->groupBy(function ($sale) {
            return $sale->created_at->format('Y-m-d');
        })->map(function ($dailySales, $date) {
            return [
                'date' => $date,
                'receipts' => $dailySales->count(),
                'total_sales' => round($dailySales->sum('total_price'), 2),
                'average_sales' => round($dailySales->avg('total_price'), 2),
            ];
        })->values();

        // Get product sales data
        $orderItems = OrderItem::with('product')
                              ->whereIn('order_id', $sales->pluck('id'))
                              ->get();

        $productSales = $orderItems->groupBy('product_id')->map(function ($items, $productId) {
            $product = $items->first()->product;
            $totalQuantity = $items->sum('quantity');
            $totalSales = $items->sum('total');
            $totalCost = $items->sum(function ($item) {
                return optional($item->product)->cost * $item->quantity;
            });
            $profit = $totalSales - $totalCost;

            return [
                'product_id' => $productId,
                'product_name' => optional($product)->name ?? 'Unknown Product',
                'qty' => $totalQuantity,
                'unit_price' => $totalQuantity > 0 ? round($totalSales / $totalQuantity, 2) : 0,
                'total' => round($totalSales, 2),
                'cost' => round($totalCost, 2),
                'profit' => round($profit, 2),
            ];
        })->filter(function ($item) {
            return !is_null($item['product_id']);
        })->sortByDesc('total')->values();

        return response()->json([
            'status' => 'success',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'totalRecipts' => $totalRecipts,
            'totalSales' => round($totalSales, 2),
            'averageSales' => round($averageSales, 2),
            'dailyBreakdown' => $dailyBreakdown,
            'productSales' => $productSales,
        ]);
    }

    //get monthly sales report
    public function getMonthlySalesReport(Request $request)
    {
        // Validate required parameters
        $request->validate([
            'business_id' => 'required|integer',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2020'
        ]);

        $businessId = $request->business_id;
        $month = $request->month;
        $year = $request->year;
        
        // Get outlet IDs for the business
        $outletIds = Outlet::where('business_id', $businessId)->pluck('id');
        
        if ($outletIds->isEmpty()) {
            return response()->json([
                'message' => 'No outlets found for this business',
                'data' => []
            ], 404);
        }

        // Get sales data for the specified month
        $sales = Order::whereIn('outlet_id', $outletIds)
                     ->whereMonth('created_at', $month)
                     ->whereYear('created_at', $year)
                     ->get();

        if ($sales->isEmpty()) {
            return response()->json([
                'month' => $month,
                'year' => $year,
                'totalRecipts' => 0,
                'totalSales' => 0,
                'averageSales' => 0,
                'dailyBreakdown' => [],
                'productSales' => [],
            ]);
        }

        $totalRecipts = $sales->count();
        $totalSales = $sales->sum('total_price');
        $averageSales = $sales->avg('total_price');

        // Group sales by date for daily breakdown
        $dailyBreakdown = $sales->groupBy(function ($sale) {
            return $sale->created_at->format('Y-m-d');
        })->map(function ($dailySales, $date) {
            return [
                'date' => $date,
                'receipts' => $dailySales->count(),
                'total_sales' => round($dailySales->sum('total_price'), 2),
                'average_sales' => round($dailySales->avg('total_price'), 2),
            ];
        })->sortBy('date')->values();

        // Get product sales data
        $orderItems = OrderItem::with('product')
                              ->whereIn('order_id', $sales->pluck('id'))
                              ->get();

        $productSales = $orderItems->groupBy('product_id')->map(function ($items, $productId) {
            $product = $items->first()->product;
            $totalQuantity = $items->sum('quantity');
            $totalSales = $items->sum('total');
            $totalCost = $items->sum(function ($item) {
                return optional($item->product)->cost * $item->quantity;
            });
            $profit = $totalSales - $totalCost;

            return [
                'product_id' => $productId,
                'product_name' => optional($product)->name ?? 'Unknown Product',
                'qty' => $totalQuantity,
                'unit_price' => $totalQuantity > 0 ? round($totalSales / $totalQuantity, 2) : 0,
                'total' => round($totalSales, 2),
                'cost' => round($totalCost, 2),
                'profit' => round($profit, 2),
                'profit_margin' => $totalSales > 0 ? round(($profit / $totalSales) * 100, 2) : 0,
            ];
        })->filter(function ($item) {
            return !is_null($item['product_id']);
        })->sortByDesc('total')->values();

        return response()->json([
            'status' => 'success',
            'month' => $month,
            'year' => $year,
            'totalRecipts' => $totalRecipts,
            'totalSales' => round($totalSales, 2),
            'averageSales' => round($averageSales, 2),
            'dailyBreakdown' => $dailyBreakdown,
            'productSales' => $productSales,
        ]);
    }
}
