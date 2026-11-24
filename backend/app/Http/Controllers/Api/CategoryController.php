<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'categories' => Category::where('is_active', true)
                ->select('id', 'name', 'slug', 'description', 'image')
                ->get(),
        ]);
    }
}
