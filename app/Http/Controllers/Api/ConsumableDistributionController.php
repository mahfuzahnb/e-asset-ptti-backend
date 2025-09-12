<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consumable;
use App\Models\ConsumableMovement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ConsumableDistributionController extends Controller
{
    /**
     * Distribute consumable to user
     */
    public function distribute(Request $request, Consumable $consumable)
    {
        $validated = $request->validate([
            'qty' => 'required|integer|min:1',
            'receiver' => 'required|exists:users,id',
            'notes' => 'nullable|string|max:255', // Optional notes field
        ]);

        // Check if enough stock available
        if ($validated['qty'] > $consumable->qty) {
            return response()->json([
                'success' => false,
                'message' => "Insufficient stock. Available: {$consumable->qty}"
            ], 400);
        }

        return DB::transaction(function () use ($validated, $consumable) {
            // Get receiver info
            $receiver = User::find($validated['receiver']);
            
            // Store before values
            $beforeQty = $consumable->qty;
            $beforeValue = $consumable->value;
            $beforePer = $consumable->value_per_unit_goods;

            // Calculate distribution value
            $distributionValue = $beforePer * $validated['qty'];

            // Update consumable stock
            $afterQty = $beforeQty - $validated['qty'];
            $afterValue = $beforeValue - $distributionValue;
            $afterPer = $afterQty > 0 ? $afterValue / $afterQty : 0;

            $consumable->update([
                'qty' => $afterQty,
                'value' => $afterValue,
                'value_per_unit_goods' => $afterPer,
                'last_update_by' => Auth::id(),
            ]);

            // Create movement record
            ConsumableMovement::create([
                'id_consumable' => $consumable->id,
                'id_purchase' => null, // No purchase for distribution
                'receiver' => $validated['receiver'], // Store receiver ID
                'movement_type' => 'out',
                'qty_before' => $beforeQty,
                'qty_after' => $afterQty,
                'value_before' => $beforeValue,
                'value_after' => $afterValue,
                'value_per_unit_goods_before' => $beforePer,
                'value_per_unit_goods_after' => $afterPer,
                'notes' => $validated['notes'] ?? "Distributed {$validated['qty']} units to {$receiver->username}",
                'created_by' => Auth::id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Consumable distributed successfully',
                'data' => [
                    'consumable' => $consumable->fresh(),
                    'distributed_qty' => $validated['qty'],
                    'receiver' => $receiver->username,
                    'remaining_stock' => $afterQty,
                ]
            ]);
        });
    }

    /**
     * Get distribution history for a consumable
     */
    public function history(Consumable $consumable)
    {
        $movements = ConsumableMovement::where('id_consumable', $consumable->id)
            ->where('movement_type', 'out')
            ->whereNotNull('receiver')
            ->with(['receiver:id,name', 'creator:id,name'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $movements
        ]);
    }

    /**
     * Get all consumable distributions
     */
    public function index(Request $request)
    {
        $query = ConsumableMovement::with([
            'consumable.item:id,name',
            'receiver:id,name', 
            'creator:id,name'
        ])
        ->where('movement_type', 'out')
        ->whereNotNull('receiver');

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Filter by receiver
        if ($request->filled('receiver')) {
            $query->where('receiver', $request->receiver);
        }

        // Filter by item
        if ($request->filled('item')) {
            $query->whereHas('consumable', function($q) use ($request) {
                $q->where('id_item', $request->item);
            });
        }

        $distributions = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $distributions
        ]);
    }
}