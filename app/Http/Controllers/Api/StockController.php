<?php

namespace App\Http\Controllers\Api;

use App\Models\Stock;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class StockController extends Controller
{
    /**
     * Get all stocks with filters & pagination
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $location = $request->query('location');
        $status = $request->query('status');

        $query = Stock::with(['item', 'location', 'status']);

        if ($search) {
            $query->whereHas('item', function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%");
            });
        }

        if ($location) {
            $query->where('id_location', $location);
        }

        if ($status) {
            $query->where('id_status', $status);
        }

        $stocks = $query->paginate(10);

        return response()->json($stocks);
    }

    /**
     * Show detail stock
     */
    public function show(Stock $stock)
    {
        return response()->json($stock->load(['item', 'location', 'status', 'movements']));
    }
}
