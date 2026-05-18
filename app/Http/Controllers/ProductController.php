<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{

    public function index()
    {
        return response()->json(Product::all(), 200);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'description' => 'nullable|string',

        ]);

        $product = Product::create($validatedData);
        return response()->json([
            'message' => 'Product created successfully!',
            'product' => $product,
            'served_by_port' => request()->server('SERVER_PORT') // هاد السطر سحري للمناقشة!
        ], 201);
    }


    public function show(Product $product)
    {
        return response()->json($product, 200);
    }


    public function update(Request $request, Product $product)
    {
        $validatedData = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric',
            'description' => 'nullable|string',
        ]);

        $product->update($validatedData);
        return response()->json($product, 200);
    }


    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json(['message' => 'Product deleted successfully'], 200);
    }
}
