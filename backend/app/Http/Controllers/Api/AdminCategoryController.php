<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class AdminCategoryController extends Controller
{
    private function ensureAdmin(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Admin access required.');
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        return response()->json([
            'success' => true,
            'categories' => Category::withCount('competitions')
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'slug' => 'required|string|max:255|unique:categories,slug',
            'description' => 'nullable|string',
            'image' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $category = Category::create($data);

        return response()->json([
            'success' => true,
            'category' => $category,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $this->ensureAdmin($request);

        $category = Category::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255|unique:categories,name,' . $id,
            'slug' => 'sometimes|required|string|max:255|unique:categories,slug,' . $id,
            'description' => 'nullable|string',
            'image' => 'nullable|string|max:500',
            'is_active' => 'sometimes|boolean',
        ]);

        $category->update($data);

        return response()->json([
            'success' => true,
            'category' => $category,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $this->ensureAdmin($request);

        $category = Category::findOrFail($id);

        if ($category->competitions()->exists() || $category->questions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'This category has competitions or questions. Deactivate it instead.',
            ], 422);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Category deleted.',
        ]);
    }
}
