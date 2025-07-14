<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ApiProductController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        }

        if ($request->has('status')) {
            $status = $request->input('status');
            $query->where('status', $status);
        }

        $products = $query->paginate(10);
        return $this->successResponse($products, 'Product list');
    }

    public function show($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return $this->errorResponse('Product not found', 404);
        }

        return $this->successResponse($product, 'Product retrieved successfully');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'description' => 'required|string',
            'price' => 'required|numeric',
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'display_start' => 'nullable|date',
            'display_end' => 'nullable|date',
            'status' => 'required|string',
            'stock' => 'required|integer',
        ]);

        $photoPath = $request->file('photo')->store('products', 'public');

        $data = $request->only([
            'name',
            'description',
            'price',
            'display_start',
            'display_end',
            'status',
            'stock'
        ]);

        $data['photo_url'] = $photoPath;
        $data['admin_id'] = Auth::id();

        Product::create($data);

        return $this->successResponse($data, 'Product created successfully', 201);
    }

    public function update(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return $this->errorResponse('Product not found', 404);
        }

        $request->validate([
            'name' => 'required|string',
            'description' => 'required|string',
            'price' => 'required|numeric',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'display_start' => 'nullable|date',
            'display_end' => 'nullable|date',
            'status' => 'required|string',
            'stock' => 'required|integer',
        ]);

        $data = $request->except('photo');

        if ($request->hasFile('photo')) {
            if ($product->photo_url && Storage::disk('public')->exists($product->photo_url)) {
                Storage::disk('public')->delete($product->photo_url);
            }
            $photoPath = $request->file('photo')->store('products', 'public');
            $data['photo_url'] = $photoPath;
        }
        $data['admin_id'] = Auth::id();
        $product->update($data);
        return $this->successResponse($product, 'Product updated successfully');
    }

    public function destroy($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return $this->errorResponse('Product not found', 404);
        }

        if ($product->photo_url && Storage::disk('public')->exists($product->photo_url)) {
            Storage::disk('public')->delete($product->photo_url);
        }
        $product->delete();

        return $this->successResponse(null, 'Product deleted successfully');
    }
}
