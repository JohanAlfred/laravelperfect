<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $query = Item::query();
        
        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%")
                ->orWhere('sku', 'like', "%{$request->search}%");
        }
        
        if ($request->category) {
            $query->where('category', $request->category);
        }
        
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }
        
        $items = $query->orderBy('name')->paginate(20);
        
        return response()->json($items);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:items,sku',
            'category' => 'nullable|string|max:255',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'min_stock' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $item = Item::create($request->all());
        
        return response()->json(['message' => 'Item created successfully', 'item' => $item], 201);
    }

    public function show(Item $item)
    {
        return response()->json($item);
    }

    public function update(Request $request, Item $item)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'sku' => 'sometimes|string|unique:items,sku,' . $item->id,
            'category' => 'nullable|string|max:255',
            'cost_price' => 'sometimes|numeric|min:0',
            'selling_price' => 'sometimes|numeric|min:0',
            'min_stock' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $item->update($request->all());
        
        return response()->json(['message' => 'Item updated successfully', 'item' => $item]);
    }

    public function destroy(Item $item)
    {
        $item->delete();
        
        return response()->json(['message' => 'Item deleted successfully']);
    }

    public function getActiveItems()
    {
        $items = Item::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'category', 'selling_price', 'cost_price']);
        
        return response()->json($items);
    }

    public function getCategories()
    {
        $categories = Item::whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->pluck('category')
            ->sort();
        
        return response()->json($categories);
    }
}