<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('admin.products.index', [
            'products' => Product::with('category')->latest()->paginate(12),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', ['categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['slug'] = Str::slug(($data['slug'] ?? '') ?: $data['name']);
        $this->validateUniqueSlug($data['slug']);
        unset($data['image']);
        $data['image_path'] = $request->file('image')?->store('products', 'public');
        $data['is_active'] = $request->boolean('is_active');

        Product::create($data);

        return redirect()->route('admin.products.index')->with('status', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validatedData($request, $product);
        $data['slug'] = Str::slug(($data['slug'] ?? '') ?: $data['name']);
        $this->validateUniqueSlug($data['slug'], $product);
        $data['is_active'] = $request->boolean('is_active');
        $oldImage = $product->image_path;
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

        if ($request->hasFile('image') && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.products.index')->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $imagePath = $product->image_path;
        $product->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()->route('admin.products.index')->with('status', 'Produk berhasil dihapus.');
    }

    private function validatedData(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product)],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'description' => ['required', 'string', 'max:10000'],
            'product_type' => ['required', 'string', 'max:100'],
            'origin' => ['nullable', 'string', 'max:255'],
            'weight_grams' => ['required', 'integer', 'min:1', 'max:1000000'],
            'roast_level' => ['nullable', 'string', 'max:100'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    private function validateUniqueSlug(string $slug, ?Product $product = null): void
    {
        Validator::make(['slug' => $slug], [
            'slug' => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product)],
        ], ['slug.unique' => 'Slug produk sudah digunakan.'])->validate();
    }
}
