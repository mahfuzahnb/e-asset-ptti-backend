<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\StockDetail;
use App\Http\Resources\StockDetailResource;


class StockDetailController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = StockDetail::with(['purchase', 'item']);

        if ($search = $request->input('search')) {
            $query->whereHas('item', function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%");
            });
        }

        // filter by item_id
        if ($request->has('id_item')) {
            $query->where('id_item', $request->id_item);
        }   

        $stockDetails = $query->paginate(10);

        return StockDetailResource::collection($stockDetails);
    }

    public function show($id)
    {
        $stockDetail = StockDetail::with(['purchase', 'item.type'])->findOrFail($id);
        return new StockDetailResource($stockDetail);
    }


    /**
     * Store a newly created resource in storage.
     */
    // public function store(Request $request)
    // {
    //     $validated = $request->validate([
    //         'id_purchase' => 'required|exists:purchases,id',
    //         'id_item' => 'required|exists:items,id',
    //         'end_period' => 'nullable|date',
    //         'current_period' => 'nullable|integer',
    //         'unit_price' => 'required|integer',
    //     ]);
    //     $stockDetail = StockDetail::create($validated);
    //     return response()->json($stockDetail, 201);
    // }

    /**
     * Display the specified resource.
     */
    // public function show($id)
    // {
    //     $detail = StockDetail::with(['purchase', 'item'])->findOrFail($id);
    //     return response()->json($detail);
    // }

    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, StockDetail $stockDetail)
    // {
    //     $validated = $request->validate([
    //         'id_purchase' => 'required|exists:purchases,id',
    //         'id_item' => 'required|exists:items,id',
    //         'end_period' => 'nullable|date',
    //         'current_period' => 'nullable|integer',
    //         'unit_price' => 'required|integer',
    //     ]);
    //     $stockDetail->update($validated);
    //     return response()->json($stockDetail);
    // }

    // /**
    //  * Remove the specified resource from storage.
    //  */
    // public function destroy(StockDetail $stockDetail)
    // {
    //     $stockDetail->delete();
    //     return response()->json(null, 204);
    // }
}
