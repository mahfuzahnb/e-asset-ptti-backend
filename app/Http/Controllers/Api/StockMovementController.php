<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockMovementController extends Controller
{
    private function generateNotes($type, $data, $userNotes = null)
    {
        $systemNotes = match ($type) {
            'in' => "Stock in from purchase PO: {$data['po_number']}",
            'out' => "Stock out for distribution #{$data['distribution_number']}",
            'adjustment' => "Stock adjustment - {$data['reason']}",
            'transfer' => "Transfer from {$data['from']} to {$data['to']}",
            default => "Stock movement",
        };

        if ($userNotes) {
            return $systemNotes . ' | Note: ' . $userNotes;
        }

        return $systemNotes;
    }

    // public function index()
    // {
    //     $movements = StockMovement::with(['stock', 'createdBy'])->paginate(10);
    //     return response()->json($movements);
    // }

    public function index(Request $request)
    {
        $search = $request->query('search');
        $type = $request->query('type'); // in, out, adjustment, transfer
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = StockMovement::with(['stock.item', 'stock.location', 'purchase', 'user']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('stock.item', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($type) {
            $query->where('movement_type', $type);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $movements = $query->orderBy('created_at', 'desc')->paginate(10);

        return response()->json($movements);
    }

    /**
     * Show detail stock movement
     */
    public function show(StockMovement $stockMovement)
    {
        return response()->json($stockMovement->load(['stock.item', 'stock.location', 'purchase', 'user']));
    }

    // public function store(Request $request)
    // {
    //     $validated = $request->validate([
    //         'id_stock' => 'required|exists:stocks,id',
    //         'movement_type' => 'required|in:in,out,adjustment,transfer',
    //         'quantity' => 'required|integer|min:1',
    //         'notes_data' => 'required|array',
    //         'notes_data.po_number' => 'required_if:movement_type,in',
    //         'notes_data.distribution_number' => 'required_if:movement_type,out',
    //         'notes_data.reason' => 'required_if:movement_type,adjustment',
    //         'notes_data.from' => 'required_if:movement_type,transfer',
    //         'notes_data.to' => 'required_if:movement_type,transfer',
    //         'user_notes' => 'nullable|string',
    //     ]);

    //     $stock = Stock::findOrFail($validated['id_stock']);
    //     $qtyBefore = $stock->qty_available;
    //     $qtyAfter = $qtyBefore;

    //     DB::beginTransaction();

    //     try {
    //         switch ($validated['movement_type']) {
    //             case 'in':
    //                 $qtyAfter += $validated['quantity'];
    //                 break;
    //             case 'out':
    //                 if ($stock->qty_available < $validated['quantity']) {
    //                     throw new InvalidArgumentException('Insufficient stock available.');
    //                 }
    //                 $qtyAfter -= $validated['quantity'];
    //                 break;
    //             case 'adjustment':
    //                 $qtyAfter = $stock->qty_available + $validated['quantity']; // Quantity bisa positif atau negatif
    //                 break;
    //             case 'transfer':
    //                 if ($stock->qty_available < $validated['quantity']) {
    //                     throw new InvalidArgumentException('Insufficient stock for transfer.');
    //                 }
    //                 $qtyAfter -= $validated['quantity'];
    //                 // Tambahkan logika untuk menambah stok di lokasi tujuan
    //                 break;
    //         }

    //         $notes = $this->generateNotes($validated['movement_type'], $validated['notes_data'], $validated['user_notes'] ?? null);

    //         $movement = StockMovement::create([
    //             'id_stock' => $stock->id,
    //             'movement_type' => $validated['movement_type'],
    //             'quantity' => $validated['quantity'],
    //             'qty_before' => $qtyBefore,
    //             'qty_after' => $qtyAfter,
    //             'notes' => $notes,
    //             'created_by' => Auth::id(), // Asumsi user login
    //         ]);

    //         // Update qty_available di tabel Stock
    //         $stock->update(['qty_available' => $qtyAfter, 'qty_total' => $qtyAfter + $stock->qty_reserved, 'last_updated_by' => Auth::id()]);

    //         DB::commit();

    //         return response()->json($movement, 201);
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return response()->json(['error' => $e->getMessage()], 400);
    //     }
    // }
}
