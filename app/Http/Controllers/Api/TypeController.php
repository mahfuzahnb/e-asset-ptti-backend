<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Type;
use Illuminate\Http\Request;

class TypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    // public function index(Request $request)
    // {
    //     $query = Type::query();

    //     // Fitur Pencarian
    //     if ($request->has('search')) {
    //         $query->where('name', 'ILIKE', '%' . $request->search . '%');
    //     }

    //     $types = $query->paginate(10);
    //     return response()->json($types);
    // }

    public function index(Request $request)
    {
        $query = Type::query();

        if ($request->has('search')) {
            $search = strtolower($request->search);
            $query->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"]);
        }

        if ($request->has('limit')) {
            return response()->json($query->limit($request->limit)->get());
        }

        return response()->json($query->paginate(10));
    }


    public function all()
    {
        return response()->json(Type::all());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:types,name',
        ]);

        $type = Type::create($validated);
        return response()->json($type, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Type $type)
    {
        return response()->json($type);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Type $type)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:types,name,' . $type->id,
        ]);

        $type->update($validated);
        return response()->json($type);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Type $type)
    {
        $type->delete();
        return response()->json(null, 204);
    }
}
