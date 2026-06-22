<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProductController extends Controller
{
    public function index()
    {
        $products = Cache::remember('all_products', 60, function () {
            return Product::with('inventory')->get();
        });

        return response()->json($products, 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric',
            'description' => 'nullable|string',
        ]);

        $product = Product::create($validatedData);

        Cache::forget('all_products');

        return response()->json([
            'message' => 'تم إنشاء المنتج بنجاح!',
            'product' => $product,
            'served_by_port' => request()->server('SERVER_PORT')
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }

   public function show($product)
{
    $id = $product instanceof \App\Models\Product ? $product->id : $product;
    $cacheKey = "product:{$id}";

   $product = Cache::remember($cacheKey, now()->addMinutes(60), function () use ($id) {
        return Product::with('inventory')->findOrFail($id);
    });

    return response()->json($product, 200, [], JSON_UNESCAPED_UNICODE);
}
        // public function show($product)
        // {
        //     $id = $product instanceof \App\Models\Product
        //         ? $product->id
        //         : $product;

        //     $product = Product::with('inventory')->findOrFail($id);

        //     $product->refresh();

        //     return response()->json($product, 200, [], JSON_UNESCAPED_UNICODE);
        // }
    public function update(Request $request, $product)
    {
        $id = $product instanceof \App\Models\Product ? $product->id : $product;
        $actualProduct = Product::findOrFail($id);

        $validatedData = $request->validate([
            'name' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric',
            'description' => 'nullable|string',
        ]);

        $actualProduct->update($validatedData);

        Cache::forget('all_products');
        Cache::forget("product_{$id}");

        return response()->json([
            'message' => 'تم تحديث بيانات المنتج بنجاح.',
            'product' => $actualProduct
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function destroy($product)
    {
        $id = $product instanceof \App\Models\Product ? $product->id : $product;
        $actualProduct = Product::findOrFail($id);

        $actualProduct->delete();

        Cache::forget('all_products');
        Cache::forget("product_{$id}");

        return response()->json(['message' => 'تم حذف المنتج بنجاح.'], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
