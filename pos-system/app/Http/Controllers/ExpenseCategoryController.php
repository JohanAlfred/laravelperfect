<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ExpenseCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = ExpenseCategory::query();
        
        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%");
        }
        
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }
        
        $categories = $query->orderBy('name')->paginate(20);
        
        return response()->json($categories);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:expense_categories,name',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $category = ExpenseCategory::create($request->all());
        
        return response()->json(['message' => 'Category created successfully', 'category' => $category], 201);
    }

    public function show(ExpenseCategory $category)
    {
        return response()->json($category);
    }

    public function update(Request $request, ExpenseCategory $category)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255|unique:expense_categories,name,' . $category->id,
            'description' => 'nullable|string',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $category->update($request->all());
        
        return response()->json(['message' => 'Category updated successfully', 'category' => $category]);
    }

    public function destroy(ExpenseCategory $category)
    {
        $category->delete();
        
        return response()->json(['message' => 'Category deleted successfully']);
    }

    public function getActiveCategories()
    {
        $categories = ExpenseCategory::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
        
        return response()->json($categories);
    }
}