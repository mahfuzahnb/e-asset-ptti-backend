<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consumable;
use Illuminate\Http\Request;

class ConsumableController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $consumables = Consumable::with(['item', 'unit', 'lastUpdatedBy', 'managedBy'])
            ->when($search, function ($query, $search) {
                $query->whereHas('item', function ($q) use ($search) {
                    $q->where('name', 'ILIKE', "%{$search}%"); 
                });
            })
            ->paginate(10);

        return response()->json($consumables);
    }

    public function show(Consumable $consumable)
    {
        return response()->json($consumable->load(['item', 'unit', 'lastUpdatedBy', 'managedBy']));
    }

    public function update(Request $request, Consumable $consumable)
    {
        $validated = $request->validate([
            'Managed_by' => 'sometimes|required|exists:departments,id',
        ]);

        $consumable->update($validated);
        return response()->json($consumable);
    }
}
