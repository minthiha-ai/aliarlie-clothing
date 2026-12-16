<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Info;
use App\Models\Product;
use App\Models\Story;
use App\Services\PhotoSizes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const DROP_LIMIT = 3;

    public function __construct(private readonly PhotoSizes $photos) {}

    public function index(): View
    {
        $drops = $this->drops();

        return view('pages.index', [
            'drops' => $drops,
            'products' => Product::query()
                ->forListing()
                ->whereKeyNot($drops->pluck('product.id')->filter()->all())
                ->orderByDesc('instock')
                ->orderBy('sort_order')
                ->latest()
                ->limit(8)
                ->get(),
            'categories' => Category::query()
                ->where('is_active', true)
                ->whereHas('products', fn (Builder $query) => $query->where('is_active', true))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'stories' => Story::query()->orderBy('sort_order')->latest()->limit(2)->get(),
            'infos' => Info::query()->orderBy('sort_order')->latest()->limit(3)->get(),
        ]);
    }

    /**
     * The stops of the opening scene: banners people can buy from first, then the newest products in stock.
     *
     * @return Collection<int, array{title: string, description: ?string, image: ?string, extras: list<string>, product: ?Product}>
     */
    private function drops(): Collection
    {
        $banners = Banner::query()
            ->with(['product' => fn (BelongsTo $query) => $query->forListing()])
            ->activeForPage('home')
            ->get();

        $drops = $banners
            ->filter(fn (Banner $banner): bool => (bool) $banner->product?->instock)
            ->unique('product_id')
            ->take(self::DROP_LIMIT)
            ->map(fn (Banner $banner): array => $this->drop($banner->product, $banner));

        $newest = Product::query()
            ->forListing()
            ->where('instock', true)
            ->whereHas('images')
            ->whereKeyNot($drops->pluck('product.id')->all())
            ->latest()
            ->limit(self::DROP_LIMIT - $drops->count())
            ->get()
            ->map(fn (Product $product): array => $this->drop($product));

        $drops = collect([...$drops, ...$newest]);

        // Nothing to buy: still open with the first banner.
        if ($drops->isEmpty() && $banners->isNotEmpty()) {
            $drops->push($this->drop(null, $banners->first()));
        }

        return $drops;
    }

    /**
     * @return array{title: string, description: ?string, image: ?string, extras: list<string>, product: ?Product}
     */
    private function drop(?Product $product, ?Banner $banner = null): array
    {
        $photos = $product?->images->pluck('image_path') ?? collect();

        return [
            'title' => $banner?->title ?? $product?->name ?? 'New in',
            'description' => $banner?->description,
            // Product photos are square and sharper than the wide banners.
            'image' => $photos->first() ?? $banner?->image,
            'extras' => $photos->slice(1, 2)->map(fn (string $path): string => $this->photos->urls($path)[800] ?? $this->photos->url($path))->values()->all(),
            'product' => $product,
        ];
    }
}
