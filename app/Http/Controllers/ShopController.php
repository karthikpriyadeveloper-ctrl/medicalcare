<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()
            ->with('category')
            ->where('status', '!=', ProductStatus::Inactive);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%");
            });
        }

        if ($categorySlug = trim((string) $request->input('category'))) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($request->filled('min_price')) {
            $min = (float) $request->input('min_price');
            $query->whereRaw('COALESCE(discount_price, price) >= ?', [$min]);
        }

        if ($request->filled('max_price')) {
            $max = (float) $request->input('max_price');
            $query->whereRaw('COALESCE(discount_price, price) <= ?', [$max]);
        }

        if ($request->input('rx') === 'otc') {
            $query->where('requires_prescription', false);
        } elseif ($request->input('rx') === 'required') {
            $query->where('requires_prescription', true);
        }

        match ($request->input('sort')) {
            'price_asc' => $query->orderByRaw('COALESCE(discount_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(discount_price, price) DESC'),
            'name_asc' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->latest(),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->where('status', '!=', ProductStatus::Inactive)])
            ->get();

        return view('shop.index', compact('products', 'categories'));
    }

    public function show(Product $product): View
    {
        abort_if($product->status === ProductStatus::Inactive, 404);

        $product->load('category');
        $relatedProducts = Product::query()
            ->with('category')
            ->where('status', ProductStatus::Active)
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->limit(4)
            ->get();

        return view('shop.show', compact('product', 'relatedProducts'));
    }
}
