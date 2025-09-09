<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    private function generateNotes($type, $data, $userNotes = null)
    {
        $systemNotes = match ($type) {
            'purchase' => "Stock in from purchase PO: " . ($data['po_number'] ?? '-'),
            'distribution' => "Stock out for distribution #" . ($data['distribution_number'] ?? '-'),
            'return' => "Stock in from asset return #" . ($data['return_number'] ?? '-'),
            'adjustment' => "Stock adjustment - " . ($data['reason'] ?? '-'),
            'transfer' => "Transfer from " . ($data['from'] ?? '-') . " to " . ($data['to'] ?? '-'),
            'maintenance' => "Stock movement for maintenance #" . ($data['maintenance_number'] ?? '-'),
            default => "Stock movement"
        };

        if ($userNotes) {
            return $systemNotes . ' | Note: ' . $userNotes;
        }

        return $systemNotes;
    }

    public function index(Request $request)
    {
        $query = Purchase::with(['item', 'location']);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('item', fn($i) => $i->where('name', 'ILIKE', "%{$search}%"))
                    ->orWhere('po_number', 'ILIKE', "%{$search}%")
                    ->orWhere('invoice_number', 'ILIKE', "%{$search}%");
            });
        }

        // Filter method
        if ($request->method && $request->method !== 'all') {
            $query->where('method', $request->method);
        }

        // Filter date
        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        // Show deleted (withTrashed)
        if ($request->boolean('with_trashed')) {
            $query->withTrashed();
        }

        $purchases = $query->orderBy('date', 'desc')->paginate(10);

        return response()->json($purchases);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_item' => 'required|exists:items,id',
            'id_location' => 'required|exists:locations,id',
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'date' => 'required|date',
            'method' => 'required|in:pengadaan,non pengadaan',
            'po_number' => 'nullable|string|max:100',
            'invoice_number' => 'nullable|string|max:100',
            'warranty_date' => 'nullable|date',
            'evidence' => 'nullable|array',
            'evidence.*' => 'file|mimes:pdf,jpg,png|max:2048',
        ]);

        // Simpan file evidence
        $paths = [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                $paths[] = $file->store('evidence', 'public');
            }
        }
        $validated['evidence'] = $paths ? json_encode($paths) : null;

        return DB::transaction(function () use ($validated, $request) {
            // Simpan purchase
            $purchase = Purchase::create($validated);

            // Ambil stock atau buat baru
            $stock = Stock::firstOrCreate(
                [
                    'id_item' => $purchase->id_item,
                    'id_location' => $purchase->id_location,
                ],
                [
                    'qty_available' => 0,
                    'qty_reserved' => 0,
                    'qty_total' => 0,
                    'minimum_threshold' => 0,
                    'id_status' => 1, // default status "Good"
                    'last_updated_by' => Auth::id(),
                ]
            );

            // Update stock
            $before = $stock->qty_available;
            $after = $before + $purchase->quantity;
            $stock->update([
                'qty_available' => $after,
                'qty_total' => $after + $stock->qty_reserved,
                'last_updated_by' => Auth::id(),
            ]);

            // Tambahkan StockMovement
            StockMovement::create([
                'id_stock' => $stock->id,
                'id_purchase' => $purchase->id,
                'movement_type' => 'in',
                'quantity' => $purchase->quantity,
                'qty_before' => $before,
                'qty_after' => $after,
                'notes' => $this->generateNotes('purchase', $purchase->toArray()),
                'created_by' => Auth::id(),
            ]);

            return $purchase;
        });
    }


    public function update(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'id_item' => 'required|exists:items,id',
            'id_location' => 'required|exists:locations,id',
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'date' => 'required|date',
            'method' => 'required|in:pengadaan,non pengadaan',
            'po_number' => 'nullable|string|max:100',
            'invoice_number' => 'nullable|string|max:100',
            'warranty_date' => 'nullable|date',
            'evidence' => 'nullable|array',
            'evidence.*' => 'file|mimes:pdf,jpg,png|max:2048',
            'removed_evidence' => 'nullable|array',
            'removed_evidence.*' => 'string',
        ]);

        return DB::transaction(function () use ($request, $validated, $purchase) {
            // Evidence lama
            $oldFiles = $purchase->evidence ? json_decode($purchase->evidence, true) : [];

            // Hapus evidence yg dipilih
            if (!empty($validated['removed_evidence'])) {
                foreach ($validated['removed_evidence'] as $removed) {
                    if (in_array($removed, $oldFiles)) {
                        Storage::disk('public')->delete($removed);
                        $oldFiles = array_diff($oldFiles, [$removed]);
                    }
                }
            }

            // Upload evidence baru
            $newFiles = [];
            if ($request->hasFile('evidence')) {
                foreach ($request->file('evidence') as $file) {
                    $newFiles[] = $file->store('evidence', 'public');
                }
            }

            $allFiles = array_values(array_merge($oldFiles, $newFiles));
            $validated['evidence'] = $allFiles ? json_encode($allFiles) : null;

            // Update purchase
            $oldQuantity = $purchase->quantity;
            $purchase->update($validated);

            // Update stock jika quantity berubah
            if ($validated['quantity'] != $oldQuantity) {
                $stock = Stock::where('id_item', $validated['id_item'])->firstOrFail();

                $before = $stock->qty_total;
                $diff = $validated['quantity'] - $oldQuantity;

                $stock->qty_available += $diff;
                $stock->qty_total += $diff;
                $stock->last_updated_by = Auth::id();
                $stock->save();

                StockMovement::create([
                    'id_stock' => $stock->id,
                    'id_purchase' => $purchase->id,
                    'movement_type' => $diff > 0 ? 'in' : 'out',
                    'quantity' => abs($diff),
                    'qty_before' => $before,
                    'qty_after' => $stock->qty_total,
                    'notes' => $this->generateNotes($diff > 0 ? 'purchase' : 'adjustment', $validated),
                    'created_by' => Auth::id(),
                ]);
            }

            return response()->json($purchase);
        });
    }

    public function destroy(Purchase $purchase)
    {
        return DB::transaction(function () use ($purchase) {
            $purchase->delete();

            // rollback stok
            $stock = Stock::where('id_item', $purchase->id_item)->first();
            if ($stock) {
                $before = $stock->qty_total;
                $stock->qty_available -= $purchase->quantity;
                $stock->qty_total -= $purchase->quantity;
                $stock->save();

                StockMovement::create([
                    'id_stock' => $stock->id,
                    'id_purchase' => $purchase->id,
                    'movement_type' => 'out',
                    'quantity' => $purchase->quantity,
                    'qty_before' => $before,
                    'qty_after' => $stock->qty_total,
                    'notes' => "Stock adjusted due to purchase deletion",
                    'created_by' => Auth::id(),
                ]);
            }

            return response()->json(['message' => 'Purchase moved to trash']);
        });
    }

    public function restore($id)
    {
        return DB::transaction(function () use ($id) {
            $purchase = Purchase::withTrashed()->findOrFail($id);

            if ($purchase->trashed()) {
                $purchase->restore();

                $stock = Stock::firstOrCreate(
                    ['id_item' => $purchase->id_item],
                    [
                        'id_location' => 1,
                        'qty_available' => 0,
                        'qty_reserved' => 0,
                        'qty_total' => 0,
                        'minimum_threshold' => 0,
                        'id_status' => 1,
                        'last_updated_by' => Auth::id(),
                    ]
                );

                $before = $stock->qty_total;
                $stock->qty_available += $purchase->quantity;
                $stock->qty_total += $purchase->quantity;
                $stock->save();

                StockMovement::create([
                    'id_stock' => $stock->id,
                    'id_purchase' => $purchase->id,
                    'movement_type' => 'in',
                    'quantity' => $purchase->quantity,
                    'qty_before' => $before,
                    'qty_after' => $stock->qty_total,
                    'notes' => "Stock restored from purchase #{$purchase->po_number}",
                    'created_by' => Auth::id(),
                ]);

                return response()->json(['message' => 'Purchase restored successfully']);
            }

            return response()->json(['message' => 'Purchase is not deleted'], 400);
        });
    }

    public function forceDelete($id)
    {
        $purchase = Purchase::withTrashed()->findOrFail($id);

        if ($purchase->trashed()) {
            $purchase->forceDelete();
            return response()->json(['message' => 'Purchase permanently deleted']);
        }

        return response()->json(['message' => 'Purchase must be deleted first'], 400);
    }
}
