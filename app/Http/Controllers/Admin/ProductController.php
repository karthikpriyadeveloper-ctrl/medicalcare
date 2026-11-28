<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    use HandlesPublicUploads;

    public function index(Request $request): View
    {
        $query = Product::query()->with('category');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $products = $query->latest()->paginate(12)->withQueryString();
        $categories = Category::query()->orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['status' => ProductStatus::Active, 'stock_quantity' => 10]),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $imagePath = $this->replacePublicImage($request->file('image'), null, 'products');
        $status = $this->resolveStockStatus((int) $validated['stock_quantity'], ProductStatus::from($validated['status']));

        Product::query()->create(array_merge($validated, [
            'slug' => $this->uniqueSlug($validated['name']),
            'image' => $imagePath,
            'status' => $status,
            'requires_prescription' => $request->boolean('requires_prescription'),
            'is_featured' => $request->boolean('is_featured'),
        ]));

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product->id);
        $imagePath = $this->replacePublicImage($request->file('image'), $product->image, 'products');
        $status = $this->resolveStockStatus((int) $validated['stock_quantity'], ProductStatus::from($validated['status']));

        $product->update(array_merge($validated, [
            'slug' => $product->name !== $validated['name'] ? $this->uniqueSlug($validated['name'], $product->id) : $product->slug,
            'image' => $imagePath,
            'status' => $status,
            'requires_prescription' => $request->boolean('requires_prescription'),
            'is_featured' => $request->boolean('is_featured'),
        ]));

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->deletePublicImage($product->image);
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:180'],
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'lt:price'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'manufacturer' => ['nullable', 'string', 'max:150'],
        ]);
    }

    private function resolveStockStatus(int $stockQuantity, ProductStatus $requestedStatus): ProductStatus
    {
        if ($stockQuantity === 0 && $requestedStatus === ProductStatus::Active) {
            return ProductStatus::OutOfStock;
        }

        return $requestedStatus;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Product::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
