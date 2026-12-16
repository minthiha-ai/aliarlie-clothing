<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Story;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    private const SORTS = [
        'default' => 'Featured',
        'latest' => 'Newest',
        'lowest_price' => 'Price, low to high',
        'highest_price' => 'Price, high to low',
    ];

    public function index(Request $request): View
    {
        $sort = $request->string('sort')->toString();
        $sort = array_key_exists($sort, self::SORTS) ? $sort : 'default';
        $size = $request->string('size')->toString();
        $search = $request->string('search')->trim()->toString();

        $products = Product::query()
            ->forListing()
            ->when($request->integer('category'), fn (Builder $query, int $category) => $query->where('category_id', $category))
            ->when($request->boolean('in_stock'), fn (Builder $query) => $query->where('instock', true))
            ->when($size !== '', fn (Builder $query) => $query->whereHas(
                'variants',
                fn (Builder $query) => $query->purchasable()->where('size', $size)
            ))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.preg_replace('/[!%_]/', '!$0', $search).'%';
                $query->where(fn (Builder $query) => $query
                    ->whereRaw("name LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$term]));
            });

        match ($sort) {
            'latest' => $products->latest(),
            'lowest_price' => $products->orderByRaw('COALESCE(discount_price, price) asc'),
            'highest_price' => $products->orderByRaw('COALESCE(discount_price, price) desc'),
            default => $products->orderByDesc('instock')->orderBy('sort_order')->latest(),
        };

        return view('shop.index', [
            // The id keeps pages stable when products tie on price or date.
            'products' => $products->orderByDesc('id')->paginate(12)->withQueryString(),
            'banner' => Banner::forPage('shop'),
            'categories' => Category::query()
                ->where('is_active', true)
                ->whereHas('products', fn (Builder $query) => $query->where('is_active', true))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'sizes' => ProductVariant::sortSizes(ProductVariant::query()->purchasable()->distinct()->pluck('size')),
            'sorts' => self::SORTS,
            'sort' => $sort,
            'size' => $size,
            'search' => $search,
        ]);
    }

    /**
     * Only the number in the link counts, so old links and links from before a rename still work.
     */
    public function product(Request $request, string $key): View|RedirectResponse
    {
        $product = Product::query()->forListing()->with('category')->findOrFail((int) $key);

        if ($key !== $product->urlKey()) {
            return redirect()->to($product->url().($request->getQueryString() ? "?{$request->getQueryString()}" : ''), 301);
        }

        $relatedProducts = Product::query()
            ->forListing()
            ->whereKeyNot($product->id)
            ->orderByDesc('instock')
            ->orderByRaw('category_id = ? desc', [$product->category_id])
            ->orderBy('sort_order')
            ->latest()
            ->limit(4)
            ->get();

        // Two variants can share a size and colour, so the one with more stock is offered.
        $variants = $product->variants
            ->where('is_active', true)
            ->sortByDesc(fn (ProductVariant $variant): int => $variant->availableStock())
            ->unique(fn (ProductVariant $variant): string => "{$variant->size}|{$variant->color}")
            ->values();

        return view('shop.product', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'colors' => $variants->sortBy('id')->pluck('color')->unique()->values(),
            'sizes' => ProductVariant::sortSizes($variants->pluck('size')),
            'variantOptions' => $variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'size' => (string) $variant->size,
                'color' => (string) $variant->color,
                'price' => $variant->currentPrice(),
                // Capped so the page never shows how much stock the shop holds.
                'max' => min($variant->availableStock(), 10),
                'low' => $variant->availableStock() > 0 && $variant->availableStock() <= ProductVariant::LOW_STOCK,
            ]),
            'sizeGuide' => Page::query()->published()->firstWhere('slug', 'size-guide'),
        ]);
    }

    public function stories(): View
    {
        return view('shop.stories', [
            'banner' => Banner::forPage('collection'),
            'stories' => Story::query()->orderBy('sort_order')->latest()->get(),
        ]);
    }

    public function story(Story $story): View
    {
        return view('shop.story', ['story' => $story]);
    }

    public function collection(string $slug): View
    {
        $collection = Collection::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('shop.collection', [
            'collection' => $collection,
            'products' => $collection->products()->forListing()->paginate(12),
        ]);
    }
}
