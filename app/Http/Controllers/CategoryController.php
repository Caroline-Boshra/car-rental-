<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    
    public function index()
    {
        
        $categories = Category::select('id','name','description')->get();

        return response()->json([
            'categories' => $categories
        ]);
    }


    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string',
        ]);

        $category = Category::firstOrCreate(
            ['name' => $validated['name']],
            ['description' => $validated['description'] ?? null] 
        );

        return response()->json([
            'message' => $category->wasRecentlyCreated 
                ? 'Category created successfully'
                : 'Category already exists',
            'category' => $category
        ]);
    }


    
    public function update(Request $request, $id)
    {
        $category = Category::find($id);
        
        if (!$category) {
            return response()->json(['message' => 'Category not founded']);
        }
        
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
        ]);

        $category->update($validated);

        return response()->json([
            'message' => 'Category updated successfully',
            'category' => $category
        ]);
    }

   
    public function destroy($id)
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['message' => 'Category not founded']);
        }
        $category->delete();

        return response()->json(['message' => 'Category deleted successfully']);
    }
}