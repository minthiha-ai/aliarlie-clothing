<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\Story;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $banner = Banner::forPage('shop');
        $categories = Category::query()
            ->where('is_active', true)
            ->withCount(['products' => function ($query) {
                $query->where('is_active', true);
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $perPage = (int) $request->input('per_page', 12);
        if (! in_array($perPage, [12, 15, 30], true)) {
            $perPage = 12;
        }
        $sort = $request->input('sort', 'default');
        $allowedSorts = ['default', 'latest', 'oldest', 'lowest_price', 'highest_price'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'default';
        }

        $productsQuery = Product::query()
            ->where('is_active', true)
            ->with([
                'images' => function ($query) {
                    $query->orderByDesc('is_primary');
                },
            ]);

        if ($request->filled('category')) {
            $productsQuery->where('category_id', $request->input('category'));
        }
        if ($request->filled('search')) {
            $escaped = preg_replace('/[!%_]/', '!$0', $request->string('search')->toString());
            $term = "%{$escaped}%";
            $productsQuery->where(function ($query) use ($term): void {
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$term]);
            });
        }

        match ($sort) {
            'latest' => $productsQuery->latest(),
            'oldest' => $productsQuery->oldest(),
            'lowest_price' => $productsQuery->orderByRaw('COALESCE(discount_price, price) asc'),
            'highest_price' => $productsQuery->orderByRaw('COALESCE(discount_price, price) desc'),
            default => $productsQuery->orderBy('sort_order')->latest(),
        };

        $products = $productsQuery->paginate($perPage)->withQueryString();

        return view('shop.index', compact('products', 'banner', 'categories'));
    }

    public function product($id)
    {
        $banner = Banner::forPage('shop');
        $product = Product::query()
            ->where('is_active', true)
            ->with([
                'category',
                'images' => function ($query) {
                    $query->orderByDesc('is_primary');
                },
                'variants' => function ($query) {
                    $query->where('is_active', true)->with('stock');
                },
            ])
            ->findOrFail($id);

        $relatedProducts = Product::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->with([
                'images' => function ($query) {
                    $query->orderByDesc('is_primary');
                },
            ])
            ->orderBy('sort_order')
            ->latest()
            ->limit(4)
            ->get();

        return view('shop.product', compact('product', 'relatedProducts', 'banner'));
    }

    public function stories()
    {
        $banner = Banner::forPage('collection');

        $stories = Story::query()
            ->orderBy('sort_order')
            ->latest()
            ->get();

        return view('shop.stories', [
            'banner' => $banner,
            'stories' => $stories,
        ]);
    }

    public function story(Story $story)
    {
        $banner = Banner::forPage('collection');

        return view('shop.story', [
            'banner' => $banner,
            'story' => $story,
        ]);
    }

    public function collection($slug)
    {
        $banner = Banner::forPage('collection');

        $collection = Collection::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->withCount('products')
            ->firstOrFail();

        $products = $collection->products()
            ->where('is_active', true)
            ->with([
                'images' => function ($query) {
                    $query->orderByDesc('is_primary');
                },
                'category',
            ])
            ->paginate(12);

        return view('shop.collection', [
            'banner' => $banner,
            'collection' => $collection,
            'products' => $products,
        ]);
    }
}
