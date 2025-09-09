<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ItemStatus;

class ItemStatusController extends Controller
{
    public function index(Request $request)
    {
        $query = ItemStatus::query();

        // Search
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('description', 'like', '%' . $request->search . '%');
        }

        return response()->json($query->paginate(10));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:50',
            'description' => 'nullable|string',
            'color'       => 'nullable|string|max:7',
        ]);

        $status = ItemStatus::create($validated);

        return response()->json([
            'message' => 'Item status created successfully',
            'data'    => $status,
        ], 201);
    }

    public function show(ItemStatus $itemStatus)
    {
        return response()->json($itemStatus);
    }

    public function update(Request $request, ItemStatus $itemStatus)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:50',
            'description' => 'nullable|string',
            'color'       => 'nullable|string|max:7',
        ]);

        $itemStatus->update($validated);

        return response()->json([
            'message' => 'Item status updated successfully',
            'data'    => $itemStatus,
        ]);
    }

    public function destroy(ItemStatus $itemStatus)
    {
        $itemStatus->delete();

        return response()->json([
            'message' => 'Item status deleted successfully',
        ]);
    }
}
