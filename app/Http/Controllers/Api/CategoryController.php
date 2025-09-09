<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    // public function index(Request $request)
    // {
    //     $query = Category::query();

    //     // Fitur Pencarian
    //     if ($request->has('search')) {
    //         $query->where('name', 'ILIKE', '%' . $request->search . '%');
    //     }

    //     $categories = $query->paginate(10);
    //     return response()->json($categories);
    // }

    public function index(Request $request)
{
    $query = Category::query();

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
        return response()->json(Category::all());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:categories,name',
        ]);

        $category = Category::create($validated);
        return response()->json($category, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        return response()->json($category);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:categories,name,' . $category->id,
        ]);

        $category->update($validated);
        return response()->json($category);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        $category->delete();
        return response()->json(null, 204);
    }
}
