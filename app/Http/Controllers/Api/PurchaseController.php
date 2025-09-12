<?php

// namespace App\Http\Controllers\Api;

// use App\Http\Controllers\Controller;
// use App\Models\Purchase;
// use App\Models\Stock;
// use App\Models\StockMovement;
// use App\Models\StockDetail;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Storage;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\DB;
// use Carbon\Carbon;

// class PurchaseController extends Controller
// {
//     /**
//      * Generate system notes for stock movement
//      */
//     private function generateNotes($type, $data, $userNotes = null): string
//     {
//         $systemNotes = match ($type) {
//             'purchase'     => "Stock in from purchase PO: " . ($data['po_number'] ?? '-'),
//             'distribution' => "Stock out for distribution #" . ($data['distribution_number'] ?? '-'),
//             'return'       => "Stock in from asset return #" . ($data['return_number'] ?? '-'),
//             'adjustment'   => "Stock adjustment - " . ($data['reason'] ?? '-'),
//             'transfer'     => "Transfer from " . ($data['from'] ?? '-') . " to " . ($data['to'] ?? '-'),
//             'maintenance'  => "Stock movement for maintenance #" . ($data['maintenance_number'] ?? '-'),
//             default        => "Stock movement"
//         };

//         return $userNotes ? $systemNotes . ' | Note: ' . $userNotes : $systemNotes;
//     }

//     /**
//      * List purchases with filters
//      */
//     public function index(Request $request)
//     {
//         $query = Purchase::with(['item.type', 'location']);

//         // Search
//         if ($request->filled('search')) {
//             $search = $request->search;
//             $query->where(function ($q) use ($search) {
//                 $q->whereHas('item', fn($i) => $i->where('name', 'ILIKE', "%{$search}%"))
//                     ->orWhere('po_number', 'ILIKE', "%{$search}%")
//                     ->orWhere('invoice_number', 'ILIKE', "%{$search}%");
//             });
//         }

//         // Filter method
//         if ($request->method && $request->method !== 'all') {
//             $query->where('method', $request->method);
//         }

//         // Filter date range
//         if ($request->filled('date_from')) {
//             $query->whereDate('date', '>=', $request->date_from);
//         }
//         if ($request->filled('date_to')) {
//             $query->whereDate('date', '<=', $request->date_to);
//         }

//         // Show deleted (withTrashed)
//         if ($request->boolean('with_trashed')) {
//             $query->withTrashed();
//         }

//         $purchases = $query->orderBy('date', 'desc')->paginate(10);
//         return response()->json($purchases);
//     }

//     /**
//      * Store new purchase and update stock + details
//      */
//     public function store(Request $request)
//     {
//         $validated = $request->validate([
//             'id_item'       => 'required|exists:items,id',
//             'id_location'   => 'required|exists:locations,id',
//             'quantity'      => 'required|integer|min:1',
//             'total_price'   => 'required|numeric|min:0',
//             'date'          => 'required|date',
//             'method'        => 'required|in:pengadaan,non pengadaan',
//             'po_number'     => 'nullable|string|max:100',
//             'invoice_number' => 'nullable|string|max:100',
//             'warranty_date' => 'nullable|date',
//             'evidence'      => 'nullable|array',
//             'evidence.*'    => 'file|mimes:pdf,jpg,png|max:2048',
//         ]);

//         // Upload evidence
//         $paths = [];
//         if ($request->hasFile('evidence')) {
//             foreach ($request->file('evidence') as $file) {
//                 $paths[] = $file->store('evidence', 'public');
//             }
//         }
//         $validated['evidence'] = $paths ? json_encode($paths) : null;

//         return DB::transaction(function () use ($validated) {
//             /** @var Purchase $purchase */
//             $purchase = Purchase::create($validated);

//             // Ambil / buat stock
//             $stock = Stock::firstOrCreate(
//                 ['id_item' => $purchase->id_item, 'id_location' => $purchase->id_location],
//                 [
//                     'qty_available'     => 0,
//                     'qty_reserved'      => 0,
//                     'qty_total'         => 0,
//                     'minimum_threshold' => 0,
//                     'id_status'         => 1,
//                     'last_updated_by'   => Auth::id(),
//                 ]
//             );

//             // Update stock qty
//             $before = $stock->qty_available;
//             $after  = $before + $purchase->quantity;
//             $stock->update([
//                 'qty_available'   => $after,
//                 'qty_total'       => $after + $stock->qty_reserved,
//                 'last_updated_by' => Auth::id(),
//             ]);

//             // Catat movement
//             StockMovement::create([
//                 'id_stock'     => $stock->id,
//                 'id_purchase'  => $purchase->id,
//                 'movement_type' => 'in',
//                 'quantity'     => $purchase->quantity,
//                 'qty_before'   => $before,
//                 'qty_after'    => $after,
//                 'notes'        => $this->generateNotes('purchase', $purchase->toArray()),
//                 'created_by'   => Auth::id(),
//             ]);

//             // Buat StockDetail per unit
//             $this->createStockDetails($purchase);

//             return $purchase;
//         });
//     }

//     /**
//      * Update purchase + sync stock & stock details
//      */
//     public function update(Request $request, Purchase $purchase)
//     {
//         $validated = $request->validate([
//             'id_item'          => 'required|exists:items,id',
//             'id_location'      => 'required|exists:locations,id',
//             'quantity'         => 'required|integer|min:1',
//             'total_price'      => 'required|numeric|min:0',
//             'date'             => 'required|date',
//             'method'           => 'required|in:pengadaan,non pengadaan',
//             'po_number'        => 'nullable|string|max:100',
//             'invoice_number'   => 'nullable|string|max:100',
//             'warranty_date'    => 'nullable|date',
//             'evidence'         => 'nullable|array',
//             'evidence.*'       => 'file|mimes:pdf,jpg,png|max:2048',
//             'removed_evidence' => 'nullable|array',
//             'removed_evidence.*' => 'string',
//         ]);

//         return DB::transaction(function () use ($request, $validated, $purchase) {
//             // handle evidence
//             $oldFiles = $purchase->evidence ? json_decode($purchase->evidence, true) : [];

//             if (!empty($validated['removed_evidence'])) {
//                 foreach ($validated['removed_evidence'] as $removed) {
//                     if (in_array($removed, $oldFiles)) {
//                         Storage::disk('public')->delete($removed);
//                         $oldFiles = array_diff($oldFiles, [$removed]);
//                     }
//                 }
//             }

//             $newFiles = [];
//             if ($request->hasFile('evidence')) {
//                 foreach ($request->file('evidence') as $file) {
//                     $newFiles[] = $file->store('evidence', 'public');
//                 }
//             }

//             $validated['evidence'] = $allFiles = array_values(array_merge($oldFiles, $newFiles)) ?: null;

//             // update purchase
//             $oldQuantity = $purchase->quantity;
//             $purchase->update($validated);

//             // jika quantity berubah, sync stock & detail
//             if ($validated['quantity'] != $oldQuantity) {
//                 $stock = Stock::where('id_item', $validated['id_item'])
//                     ->where('id_location', $validated['id_location'])
//                     ->firstOrFail();

//                 $before = $stock->qty_total;
//                 $diff   = $validated['quantity'] - $oldQuantity;

//                 $stock->qty_available += $diff;
//                 $stock->qty_total     += $diff;
//                 $stock->last_updated_by = Auth::id();
//                 $stock->save();

//                 StockMovement::create([
//                     'id_stock'     => $stock->id,
//                     'id_purchase'  => $purchase->id,
//                     'movement_type' => $diff > 0 ? 'in' : 'out',
//                     'quantity'     => abs($diff),
//                     'qty_before'   => $before,
//                     'qty_after'    => $stock->qty_total,
//                     'notes'        => $this->generateNotes($diff > 0 ? 'purchase' : 'adjustment', $validated),
//                     'created_by'   => Auth::id(),
//                 ]);

//                 // sync stock details
//                 $this->syncStockDetails($purchase, $diff);
//             }

//             return response()->json($purchase);
//         });
//     }

//     /**
//      * Soft delete purchase
//      */
//     public function destroy(Purchase $purchase)
//     {
//         return DB::transaction(function () use ($purchase) {
//             $purchase->delete();

//             $stock = Stock::where('id_item', $purchase->id_item)->first();
//             if ($stock) {
//                 $before = $stock->qty_total;
//                 $stock->qty_available -= $purchase->quantity;
//                 $stock->qty_total     -= $purchase->quantity;
//                 $stock->save();

//                 StockMovement::create([
//                     'id_stock'     => $stock->id,
//                     'id_purchase'  => $purchase->id,
//                     'movement_type' => 'out',
//                     'quantity'     => $purchase->quantity,
//                     'qty_before'   => $before,
//                     'qty_after'    => $stock->qty_total,
//                     'notes'        => "Stock adjusted due to purchase deletion",
//                     'created_by'   => Auth::id(),
//                 ]);
//             }

//             return response()->json(['message' => 'Purchase moved to trash']);
//         });
//     }

//     /**
//      * Restore soft-deleted purchase
//      */
//     public function restore($id)
//     {
//         return DB::transaction(function () use ($id) {
//             $purchase = Purchase::withTrashed()->findOrFail($id);

//             if (! $purchase->trashed()) {
//                 return response()->json(['message' => 'Purchase is not deleted'], 400);
//             }

//             $purchase->restore();

//             $stock = Stock::firstOrCreate(
//                 ['id_item' => $purchase->id_item, 'id_location' => $purchase->id_location],
//                 [
//                     'qty_available'     => 0,
//                     'qty_reserved'      => 0,
//                     'qty_total'         => 0,
//                     'minimum_threshold' => 0,
//                     'id_status'         => 1,
//                     'last_updated_by'   => Auth::id(),
//                 ]
//             );

//             $before = $stock->qty_total;
//             $stock->qty_available += $purchase->quantity;
//             $stock->qty_total     += $purchase->quantity;
//             $stock->save();

//             StockMovement::create([
//                 'id_stock'     => $stock->id,
//                 'id_purchase'  => $purchase->id,
//                 'movement_type' => 'in',
//                 'quantity'     => $purchase->quantity,
//                 'qty_before'   => $before,
//                 'qty_after'    => $stock->qty_total,
//                 'notes'        => "Stock restored from purchase #{$purchase->po_number}",
//                 'created_by'   => Auth::id(),
//             ]);

//             return response()->json(['message' => 'Purchase restored successfully']);
//         });
//     }

//     /**
//      * Permanently delete purchase
//      */
//     public function forceDelete($id)
//     {
//         $purchase = Purchase::withTrashed()->findOrFail($id);

//         if (! $purchase->trashed()) {
//             return response()->json(['message' => 'Purchase must be deleted first'], 400);
//         }

//         $purchase->forceDelete();
//         return response()->json(['message' => 'Purchase permanently deleted']);
//     }

//     /**
//      * Helper: create stock details for new purchase
//      */
//     private function createStockDetails(Purchase $purchase): void
//     {
//         $purchase->loadMissing('item.type');
//         $unitPrice    = $purchase->total_price / $purchase->quantity;
//         $usageYears   = $purchase->item->type->usage_time ?? 0;
//         $usageMonths  = (int) ($usageYears * 12);
//         $purchaseDate = Carbon::parse($purchase->date);
//         // $currentPeriod= $purchaseDate->diffInMonths(Carbon::now());
//         $currentPeriod = floor($purchaseDate->diffInMonths(Carbon::now()));

//         // if ($currentPeriod < 1) {
//         //     $currentPeriod = floor($purchaseDate->diffInDays(Carbon::now()));
//         // }

//         for ($i = 0; $i < $purchase->quantity; $i++) {
//             $endPeriod = $usageMonths > 0 ? $purchaseDate->copy()->addMonths($usageMonths) : null;

//             StockDetail::create([
//                 'id_purchase'    => $purchase->id,
//                 'id_item'        => $purchase->id_item,
//                 'unit_price'     => $unitPrice,
//                 'end_period'     => $endPeriod,
//                 'current_period' => $usageMonths > 0 ? min($currentPeriod, $usageMonths) : 0,
//             ]);
//         }
//     }

//     /**
//      * Helper: sync stock details when purchase qty changes
//      */
//     private function syncStockDetails(Purchase $purchase, int $diff): void
//     {
//         $unitPrice = $purchase->total_price / $purchase->quantity;

//         if ($diff > 0) {
//             $purchase->loadMissing('item.type');
//             $usageYears   = $purchase->item->type->usage_time ?? 0;
//             $usageMonths  = (int) ($usageYears * 12);
//             $purchaseDate = Carbon::parse($purchase->date);
//             // $currentPeriod= $purchaseDate->diffInMonths(Carbon::now());
//             $currentPeriod = floor($purchaseDate->diffInMonths(Carbon::now()));

//             // if ($currentPeriod < 1) {
//             //     $currentPeriod = floor($purchaseDate->diffInDays(Carbon::now()));
//             // }

//             for ($i = 0; $i < $diff; $i++) {
//                 $endPeriod = $usageMonths > 0 ? $purchaseDate->copy()->addMonths($usageMonths) : null;

//                 StockDetail::create([
//                     'id_purchase'    => $purchase->id,
//                     'id_item'        => $purchase->id_item,
//                     'unit_price'     => $unitPrice,
//                     'end_period'     => $endPeriod,
//                     'current_period' => $usageMonths > 0 ? min($currentPeriod, $usageMonths) : 0,
//                 ]);
//             }
//         } elseif ($diff < 0) {
//             StockDetail::where('id_purchase', $purchase->id)
//                 ->latest('id')
//                 ->take(abs($diff))
//                 ->delete();
//         }

//         // update harga per unit untuk semua baris
//         StockDetail::where('id_purchase', $purchase->id)
//             ->update(['unit_price' => $unitPrice]);
//     }
// }







namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockDetail;
use App\Models\Consumable;
use App\Models\ConsumableMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PurchaseController extends Controller
{
    /**
     * Generate system notes for stock movement
     */
    private function generateNotes($type, $data, $userNotes = null): string
    {
        $systemNotes = match ($type) {
            'purchase' => function () use ($data) {
                $method = strtolower($data['method'] ?? '');
                if ($method === 'pengadaan') {
                    return "Stock in from purchase PO: " . ($data['po_number'] ?? '-');
                } elseif ($method === 'non pengadaan') {
                    return "Stock in from purchase Invoice: " . ($data['invoice_number'] ?? '-');
                }
                return "Stock in from purchase";
            },
            'distribution' => "Stock out for distribution #" . ($data['distribution_number'] ?? '-'),
            'return'       => "Stock in from asset return #" . ($data['return_number'] ?? '-'),
            'adjustment'   => "Stock adjustment - " . ($data['reason'] ?? '-'),
            'transfer'     => "Transfer from " . ($data['from'] ?? '-') . " to " . ($data['to'] ?? '-'),
            'maintenance'  => "Stock movement for maintenance #" . ($data['maintenance_number'] ?? '-'),
            default        => "Stock movement"
        };

        // karena di case 'purchase' kita pakai closure, panggil kalau function
        if ($systemNotes instanceof \Closure) {
            $systemNotes = $systemNotes();
        }

        return $userNotes ? $systemNotes . ' | Note: ' . $userNotes : $systemNotes;
    }

    private function isConsumable(Purchase $purchase): bool
    {
        if (!$purchase->relationLoaded('item.category')) {
            $purchase->loadMissing('item.category');
        }

        $category = $purchase->item->category->name ?? '';
        return strtolower(trim($category)) === 'consumable';
    }

    /**
     * List purchases
     */
    public function index(Request $request)
    {
        $query = Purchase::with(['item.category', 'location']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('item', fn($i) => $i->where('name', 'ILIKE', "%{$search}%"))
                    ->orWhere('po_number', 'ILIKE', "%{$search}%")
                    ->orWhere('invoice_number', 'ILIKE', "%{$search}%");
            });
        }

        if ($request->method && $request->method !== 'all') {
            $query->where('method', $request->method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->date_to);
        }

        if ($request->boolean('with_trashed')) {
            $query->withTrashed();
        }

        return response()->json($query->orderBy('date', 'desc')->paginate(10));
    }

    /**
     * Store purchase → update stock/consumable
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_item'        => 'required|exists:items,id',
            'id_location'    => 'required|exists:locations,id',
            'quantity'       => 'required|integer|min:1',
            'total_price'    => 'required|numeric|min:0',
            'date'           => 'required|date',
            'method'         => 'required|in:pengadaan,non pengadaan',
            'po_number'      => 'nullable|string|max:100',
            'invoice_number' => 'nullable|string|max:100',
            'warranty_date'  => 'nullable|date',
            'evidence'       => 'nullable|array',
            'evidence.*'     => 'file|mimes:pdf,jpg,png|max:2048',
        ]);

        // Upload evidence
        $paths = [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                $paths[] = $file->store('evidence', 'public');
            }
        }
        $validated['evidence'] = $paths ? json_encode($paths) : null;

        return DB::transaction(function () use ($validated) {
            $purchase = Purchase::create($validated);
            $purchase->loadMissing('item.category');

            if ($this->isConsumable($purchase)) {
                $this->handleConsumable($purchase);
            } else {
                $this->handleInventaris($purchase);
            }

            return $purchase;
        });
    }

    /**
     * Tambahkan ke Stock + Movement + StockDetail
     */
    private function handleInventaris(Purchase $purchase): void
    {
        $stock = Stock::firstOrCreate(
            ['id_item' => $purchase->id_item, 'id_location' => $purchase->id_location],
            [
                'qty_available'     => 0,
                'qty_reserved'      => 0,
                'qty_total'         => 0,
                'minimum_threshold' => 0,
                'id_status'         => 1,
                'last_updated_by'   => Auth::id(),
            ]
        );

        $before = $stock->qty_available;
        $after  = $before + $purchase->quantity;

        $stock->update([
            'qty_available'   => $after,
            'qty_total'       => $after + $stock->qty_reserved,
            'last_updated_by' => Auth::id(),
        ]);

        StockMovement::create([
            'id_stock'      => $stock->id,
            'id_purchase'   => $purchase->id,
            'movement_type' => 'in',
            'quantity'      => $purchase->quantity,
            'qty_before'    => $before,
            'qty_after'     => $after,
            'notes'         => $this->generateNotes('purchase', $purchase->toArray()),
            'created_by'    => Auth::id(),
        ]);

        $this->createStockDetails($purchase);
    }

    /**
     * Tambahkan ke Consumable + ConsumableMovement
     */
    private function handleConsumable(Purchase $purchase): void
    {
        $consumable = Consumable::firstOrCreate(
            [
                'id_item' => $purchase->id_item,
                'id_unit' => $purchase->item->id_unit ?? 1,
            ],
            [
                'qty'                 => 0,
                'value'               => 0,
                'value_per_unit_goods' => 0,
                'last_update_by'      => Auth::id(),
                'Managed_by' => Auth::id(),
            ]
        );

        $beforeQty   = $consumable->qty;
        $beforeValue = $consumable->value;
        $beforePer   = $consumable->value_per_unit_goods;

        $afterQty   = $beforeQty + $purchase->quantity;
        $afterValue = $beforeValue + $purchase->total_price;
        $afterPer   = $afterQty > 0 ? $afterValue / $afterQty : 0;

        $notes = '';
        if ($purchase->method === 'pengadaan') {
            $notes = "Consumable stock in from purchase PO: {$purchase->po_number}";
        } elseif ($purchase->method === 'non pengadaan') {
            $notes = "Consumable stock in from purchase Invoice: {$purchase->invoice_number}";
        } else {
            $notes = "Consumable stock in from purchase";
        }

        $consumable->update([
            'qty'                 => $afterQty,
            'value'               => $afterValue,
            'value_per_unit_goods' => $afterPer,
            'last_update_by'      => Auth::id(),
            'Managed_by' => Auth::id(),
        ]);

        ConsumableMovement::create([
            'id_consumable'               => $consumable->id,
            'id_purchase'                 => $purchase->id,
            'receiver'                    => null,
            'movement_type'               => 'in',
            'qty_before'                  => $beforeQty,
            'qty_after'                   => $afterQty,
            'value_before'                => $beforeValue,
            'value_after'                 => $afterValue,
            'value_per_unit_goods_before' => $beforePer,
            'value_per_unit_goods_after'  => $afterPer,
            'notes'                       => $notes,
            'created_by'                  => Auth::id(),
        ]);
    }

    /**
     * Buat StockDetail per unit
     */
    private function createStockDetails(Purchase $purchase): void
    {
        $unitPrice    = $purchase->total_price / $purchase->quantity;
        $usageYears   = $purchase->item->type->usage_time ?? 0;
        $usageMonths  = (int) ($usageYears * 12);
        $purchaseDate = Carbon::parse($purchase->date);
        $currentPeriod = floor($purchaseDate->diffInMonths(Carbon::now()));

        for ($i = 0; $i < $purchase->quantity; $i++) {
            $endPeriod = $usageMonths > 0 ? $purchaseDate->copy()->addMonths($usageMonths) : null;

            StockDetail::create([
                'id_purchase'    => $purchase->id,
                'id_item'        => $purchase->id_item,
                'unit_price'     => $unitPrice,
                'end_period'     => $endPeriod,
                'current_period' => $usageMonths > 0 ? min($currentPeriod, $usageMonths) : 0,
            ]);
        }
    }

    private function syncStockDetails(Purchase $purchase, int $diff): void
    {
        $unitPrice = $purchase->total_price / $purchase->quantity;

        if ($diff > 0) {
            $purchase->loadMissing('item.type');
            $usageYears   = $purchase->item->type->usage_time ?? 0;
            $usageMonths  = (int) ($usageYears * 12);
            $purchaseDate = Carbon::parse($purchase->date);
            $currentPeriod = floor($purchaseDate->diffInMonths(Carbon::now()));

            for ($i = 0; $i < $diff; $i++) {
                $endPeriod = $usageMonths > 0 ? $purchaseDate->copy()->addMonths($usageMonths) : null;

                StockDetail::create([
                    'id_purchase'    => $purchase->id,
                    'id_item'        => $purchase->id_item,
                    'unit_price'     => $unitPrice,
                    'end_period'     => $endPeriod,
                    'current_period' => $usageMonths > 0 ? min($currentPeriod, $usageMonths) : 0,
                ]);
            }
        } elseif ($diff < 0) {
            StockDetail::where('id_purchase', $purchase->id)
                ->latest('id')
                ->take(abs($diff))
                ->delete();
        }

        // update harga per unit untuk semua baris
        StockDetail::where('id_purchase', $purchase->id)
            ->update(['unit_price' => $unitPrice]);
    }

    public function update(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'id_item'          => 'required|exists:items,id',
            'id_location'      => 'required|exists:locations,id',
            'quantity'         => 'required|integer|min:1',
            'total_price'      => 'required|numeric|min:0',
            'date'             => 'required|date',
            'method'           => 'required|in:pengadaan,non pengadaan',
            'po_number'        => 'nullable|string|max:100',
            'invoice_number'   => 'nullable|string|max:100',
            'warranty_date'    => 'nullable|date',
            'evidence'         => 'nullable|array',
            'evidence.*'       => 'file|mimes:pdf,jpg,png|max:2048',
            'removed_evidence' => 'nullable|array',
            'removed_evidence.*' => 'string',
        ]);

        return DB::transaction(function () use ($request, $validated, $purchase) {
            // handle evidence
            $oldFiles = $purchase->evidence ? json_decode($purchase->evidence, true) : [];

            if (!empty($validated['removed_evidence'])) {
                foreach ($validated['removed_evidence'] as $removed) {
                    if (in_array($removed, $oldFiles)) {
                        Storage::disk('public')->delete($removed);
                        $oldFiles = array_diff($oldFiles, [$removed]);
                    }
                }
            }

            $newFiles = [];
            if ($request->hasFile('evidence')) {
                foreach ($request->file('evidence') as $file) {
                    $newFiles[] = $file->store('evidence', 'public');
                }
            }

            $validated['evidence'] = $allFiles = array_values(array_merge($oldFiles, $newFiles)) ?: null;

            // update purchase
            $oldQuantity = $purchase->quantity;
            $purchase->update($validated);

            // jika quantity berubah
            if ($validated['quantity'] != $oldQuantity) {
                $diff = $validated['quantity'] - $oldQuantity;
                $purchase->loadMissing('item.category');

                // if ($purchase->item->type->category === 'Consumable') {
                if ($this->isConsumable($purchase)) {
                    // -------------------------
                    // Kategori Consumable
                    // -------------------------
                    $consumable = \App\Models\Consumable::firstOrCreate(
                        ['id_item' => $purchase->id_item, 'id_unit' => $purchase->item->id_unit],
                        [
                            'qty' => 0,
                            'value' => 0,
                            'value_per_unit_goods' => 0,
                            'last_update_by' => Auth::id(),
                            'Managed_by' => Auth::id(),
                        ]
                    );

                    $beforeQty = $consumable->qty;
                    $beforeVal = $consumable->value;

                    $consumable->qty += $diff;
                    $consumable->value += ($purchase->total_price / $purchase->quantity) * $diff;
                    $consumable->value_per_unit_goods = $consumable->qty > 0
                        ? $consumable->value / $consumable->qty
                        : 0;
                    $consumable->last_update_by = Auth::id();
                    $consumable->save();

                    \App\Models\ConsumableMovement::create([
                        'id_consumable' => $consumable->id,
                        'id_purchase'   => $purchase->id,
                        'receiver'      => Auth::id(),
                        'movement_type' => $diff > 0 ? 'in' : 'out',
                        'qty_before'    => $beforeQty,
                        'qty_after'     => $consumable->qty,
                        'value_before'  => $beforeVal,
                        'value_after'   => $consumable->value,
                        'value_per_unit_goods_before' => $beforeQty > 0 ? $beforeVal / $beforeQty : 0,
                        'value_per_unit_goods_after'  => $consumable->qty > 0 ? $consumable->value / $consumable->qty : 0,
                        'notes'        => $this->generateNotes($diff > 0 ? 'purchase' : 'adjustment', $validated),
                        'created_by'   => Auth::id(),
                    ]);
                } else {
                    // -------------------------
                    // Kategori Inventaris
                    // -------------------------
                    $stock = Stock::where('id_item', $validated['id_item'])
                        ->where('id_location', $validated['id_location'])
                        ->firstOrFail();

                    $before = $stock->qty_total;

                    $stock->qty_available += $diff;
                    $stock->qty_total     += $diff;
                    $stock->last_updated_by = Auth::id();
                    $stock->save();

                    StockMovement::create([
                        'id_stock'     => $stock->id,
                        'id_purchase'  => $purchase->id,
                        'movement_type' => $diff > 0 ? 'in' : 'out',
                        'quantity'     => abs($diff),
                        'qty_before'   => $before,
                        'qty_after'    => $stock->qty_total,
                        'notes'        => $this->generateNotes($diff > 0 ? 'purchase' : 'adjustment', $validated),
                        'created_by'   => Auth::id(),
                    ]);

                    // sync stock details
                    $this->syncStockDetails($purchase, $diff);
                }
            }

            return response()->json($purchase);
        });
    }

    public function destroy(Purchase $purchase)
    {
        return DB::transaction(function () use ($purchase) {
            $purchase->loadMissing('item.type');
            $purchase->delete();

            if ($this->isConsumable($purchase)) {
                // -------------------------
                // Kategori Consumable
                // -------------------------
                $consumable = \App\Models\Consumable::where('id_item', $purchase->id_item)->first();
                if ($consumable) {
                    $beforeQty = $consumable->qty;
                    $beforeVal = $consumable->value;

                    $consumable->qty -= $purchase->quantity;
                    $consumable->value -= $purchase->total_price;
                    $consumable->value_per_unit_goods = $consumable->qty > 0
                        ? $consumable->value / $consumable->qty
                        : 0;
                    $consumable->save();

                    \App\Models\ConsumableMovement::create([
                        'id_consumable' => $consumable->id,
                        'id_purchase'   => $purchase->id,
                        'receiver'      => Auth::id(),
                        'movement_type' => 'out',
                        'qty_before'    => $beforeQty,
                        'qty_after'     => $consumable->qty,
                        'value_before'  => $beforeVal,
                        'value_after'   => $consumable->value,
                        'value_per_unit_goods_before' => $beforeQty > 0 ? $beforeVal / $beforeQty : 0,
                        'value_per_unit_goods_after'  => $consumable->qty > 0 ? $consumable->value / $consumable->qty : 0,
                        'notes'        => "Consumable adjusted due to purchase deletion",
                        'created_by'   => Auth::id(),
                    ]);
                }
            } else {
                // -------------------------
                // Kategori Inventaris
                // -------------------------
                $stock = Stock::where('id_item', $purchase->id_item)->first();
                if ($stock) {
                    $before = $stock->qty_total;
                    $stock->qty_available -= $purchase->quantity;
                    $stock->qty_total     -= $purchase->quantity;
                    $stock->save();

                    StockMovement::create([
                        'id_stock'     => $stock->id,
                        'id_purchase'  => $purchase->id,
                        'movement_type' => 'out',
                        'quantity'     => $purchase->quantity,
                        'qty_before'   => $before,
                        'qty_after'    => $stock->qty_total,
                        'notes'        => "Stock adjusted due to purchase deletion",
                        'created_by'   => Auth::id(),
                    ]);
                }
            }

            return response()->json(['message' => 'Purchase moved to trash']);
        });
    }

    public function restore($id)
    {
        return DB::transaction(function () use ($id) {
            $purchase = Purchase::withTrashed()->findOrFail($id);
            $purchase->loadMissing('item.type');

            if (! $purchase->trashed()) {
                return response()->json(['message' => 'Purchase is not deleted'], 400);
            }

            $purchase->restore();

            if ($this->isConsumable($purchase)) {
                // -------------------------
                // Kategori Consumable
                // -------------------------
                $consumable = \App\Models\Consumable::firstOrCreate(
                    ['id_item' => $purchase->id_item, 'id_unit' => $purchase->item->id_unit],
                    [
                        'qty' => 0,
                        'value' => 0,
                        'value_per_unit_goods' => 0,
                        'last_update_by' => Auth::id(),
                        'Managed_by' => Auth::id(),
                    ]
                );

                $beforeQty = $consumable->qty;
                $beforeVal = $consumable->value;

                $consumable->qty += $purchase->quantity;
                $consumable->value += $purchase->total_price;
                $consumable->value_per_unit_goods = $consumable->qty > 0
                    ? $consumable->value / $consumable->qty
                    : 0;
                $consumable->last_update_by = Auth::id();
                $consumable->save();

                $notes = '';
                if ($purchase->method === 'pengadaan') {
                    $notes = "Consumable stock in from purchase PO: {$purchase->po_number}";
                } elseif ($purchase->method === 'non pengadaan') {
                    $notes = "Consumable stock in from purchase Invoice: {$purchase->invoice_number}";
                } else {
                    $notes = "Consumable stock in from purchase";
                }

                \App\Models\ConsumableMovement::create([
                    'id_consumable' => $consumable->id,
                    'id_purchase'   => $purchase->id,
                    'receiver'      => Auth::id(),
                    'movement_type' => 'in',
                    'qty_before'    => $beforeQty,
                    'qty_after'     => $consumable->qty,
                    'value_before'  => $beforeVal,
                    'value_after'   => $consumable->value,
                    'value_per_unit_goods_before' => $beforeQty > 0 ? $beforeVal / $beforeQty : 0,
                    'value_per_unit_goods_after'  => $consumable->qty > 0 ? $consumable->value / $consumable->qty : 0,
                    'notes'        => $notes,
                    'created_by'   => Auth::id(),
                ]);
            } else {
                // -------------------------
                // Kategori Inventaris
                // -------------------------
                $stock = Stock::firstOrCreate(
                    ['id_item' => $purchase->id_item, 'id_location' => $purchase->id_location],
                    [
                        'qty_available'     => 0,
                        'qty_reserved'      => 0,
                        'qty_total'         => 0,
                        'minimum_threshold' => 0,
                        'id_status'         => 1,
                        'last_updated_by'   => Auth::id(),
                    ]
                );

                $before = $stock->qty_total;
                $stock->qty_available += $purchase->quantity;
                $stock->qty_total     += $purchase->quantity;
                $stock->save();

                $notes = '';
                if ($purchase->method === 'pengadaan') {
                    $notes = "Stock restored from purchase #{$purchase->po_number}";
                } elseif ($purchase->method === 'non pengadaan') {
                    $notes = "Stock restored from purchase #{$purchase->invoice_number}";
                } else {
                    $notes = "Stock restored from purchase";
                }

                StockMovement::create([
                    'id_stock'     => $stock->id,
                    'id_purchase'  => $purchase->id,
                    'movement_type' => 'in',
                    'quantity'     => $purchase->quantity,
                    'qty_before'   => $before,
                    'qty_after'    => $stock->qty_total,
                    'notes'        => $notes,
                    'created_by'   => Auth::id(),
                ]);
            }

            return response()->json(['message' => 'Purchase restored successfully']);
        });
    }


    public function forceDelete($id)
    {
        return DB::transaction(function () use ($id) {
            $purchase = Purchase::withTrashed()->findOrFail($id);
            $purchase->loadMissing('item.type');

            if (! $purchase->trashed()) {
                return response()->json(['message' => 'Purchase must be deleted first'], 400);
            }

            // if ($purchase->item->type->category === 'Consumable') {
            if ($this->isConsumable($purchase)) {
                // -------------------------
                // Kategori Consumable
                // -------------------------
                $consumable = \App\Models\Consumable::where('id_item', $purchase->id_item)->first();
                if ($consumable) {
                    $beforeQty = $consumable->qty;
                    $beforeVal = $consumable->value;

                    $consumable->qty -= $purchase->quantity;
                    $consumable->value -= $purchase->total_price;
                    $consumable->value_per_unit_goods = $consumable->qty > 0
                        ? $consumable->value / $consumable->qty
                        : 0;
                    $consumable->save();

                    $notes = '';
                    if ($purchase->method === 'pengadaan') {
                        $notes = "Consumable permanently deleted from purchase #{$purchase->po_number}";
                    } elseif ($purchase->method === 'non pengadaan') {
                        $notes = "Consumable permanently deleted from purchase #{$purchase->invoice_number}";
                    } else {
                        $notes = "Consumable permanently deleted from purchase";
                    }

                    \App\Models\ConsumableMovement::create([
                        'id_consumable' => $consumable->id,
                        'id_purchase'   => $purchase->id,
                        'receiver'      => Auth::id(),
                        'movement_type' => 'out',
                        'qty_before'    => $beforeQty,
                        'qty_after'     => $consumable->qty,
                        'value_before'  => $beforeVal,
                        'value_after'   => $consumable->value,
                        'value_per_unit_goods_before' => $beforeQty > 0 ? $beforeVal / $beforeQty : 0,
                        'value_per_unit_goods_after'  => $consumable->qty > 0 ? $consumable->value / $consumable->qty : 0,
                        'notes'        => $notes,
                        'created_by'   => Auth::id(),
                    ]);
                }
            } else {
                // -------------------------
                // Kategori Inventaris
                // -------------------------
                $stock = Stock::where('id_item', $purchase->id_item)
                    ->where('id_location', $purchase->id_location)
                    ->first();

                if ($stock) {
                    $before = $stock->qty_total;
                    $stock->qty_available -= $purchase->quantity;
                    $stock->qty_total     -= $purchase->quantity;
                    $stock->save();

                    $notes = '';
                    if ($purchase->method === 'pengadaan') {
                        $notes = "Stock permanently deleted from purchase #{$purchase->po_number}";
                    } elseif ($purchase->method === 'non pengadaan') {
                        $notes = "Stock permanently deleted from purchase #{$purchase->invoice_number}";
                    } else {
                        $notes = "Stock permanently deleted from purchase";
                    }

                    StockMovement::create([
                        'id_stock'     => $stock->id,
                        'id_purchase'  => $purchase->id,
                        'movement_type' => 'out',
                        'quantity'     => $purchase->quantity,
                        'qty_before'   => $before,
                        'qty_after'    => $stock->qty_total,
                        'notes'        => $notes,
                        'created_by'   => Auth::id(),
                    ]);
                }

                // Hapus stock_detail juga
                \App\Models\StockDetail::where('id_purchase', $purchase->id)->delete();
            }

            // Hapus permanen purchase
            $purchase->forceDelete();

            return response()->json(['message' => 'Purchase permanently deleted']);
        });
    }
}
