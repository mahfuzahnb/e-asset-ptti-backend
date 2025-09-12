<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConsumableMovement;
use Illuminate\Http\Request;

class ConsumableMovementController extends Controller
{
    public function index(Request $request)
    {
        $query = ConsumableMovement::with(['consumable.item', 'purchase', 'receiver', 'createdBy']);

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->whereHas('consumable.item', function ($q) use ($search) {
                $q->where('name', 'ILIKE', '%' . $search . '%'); 
            });
        }

        if ($request->has('movement_type') && !empty($request->movement_type)) {
            $query->where('movement_type', $request->movement_type);
        }

        $movements = $query->paginate(10);

        return response()->json($movements);
    }
}
