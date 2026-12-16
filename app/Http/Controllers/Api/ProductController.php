<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->query('q'), fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            ->when($request->query('category'), fn ($query, $c) => $query->where('category', $c))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json($products);
    }

    public function show(Product $product)
    {
        return response()->json(['data' => $product]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules('required'));
        $data['slug'] = $this->uniqueSlug($data['name']);
        $product = Product::create($data);

        return response()->json(['message' => 'Produk ditambahkan', 'data' => $product->fresh()], 201);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($request->validate($this->rules('sometimes')));

        return response()->json(['message' => 'Produk diperbarui', 'data' => $product]);
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json(['message' => 'Produk dihapus']);
    }

    private function rules(string $presence): array
    {
        return [
            'name' => [$presence, 'string', 'max:255'],
            'category' => [$presence, Rule::in(array_keys(Product::CATEGORIES))],
            'price' => [$presence, 'integer', 'min:0'],
            'stock' => [$presence, 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_featured' => ['sometimes', 'boolean'],
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;

        for ($i = 2; Product::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}