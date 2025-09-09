<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $query = Item::with(['category', 'type']);

        // Fitur Pencarian
        if ($request->has('search')) {
            $query->where('name', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('model', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('merk', 'ILIKE', '%' . $request->search . '%');
        }

        // Fitur Filter
        if ($request->has('category_id')) {
            $query->where('id_category', $request->category_id);
        }
        if ($request->has('type_id')) {
            $query->where('id_type', $request->type_id);
        }

        // Fitur Pagination
        $items = $query->paginate(10); // 10 item per halaman
        return response()->json($items);
    }

    public function all()
    {
        return response()->json(Item::all());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'id_category' => 'required|exists:categories,id',
            'model' => 'nullable|string',
            'id_type' => 'required|exists:types,id',
            'merk' => 'nullable|string',
        ]);
        $item = Item::create($validated);
        return response()->json($item, 201);
    }

    public function show(Item $item)
    {
        return response()->json($item->load(['category', 'type']));
    }

    public function update(Request $request, Item $item)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'id_category' => 'required|exists:categories,id',
            'model' => 'nullable|string',
            'id_type' => 'required|exists:types,id',
            'merk' => 'nullable|string',
        ]);
        $item->update($validated);
        return response()->json($item);
    }

    public function destroy(Item $item)
    {
        $item->delete();
        return response()->json(null, 204);
    }
}