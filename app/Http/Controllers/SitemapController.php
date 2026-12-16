<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use App\Models\Product;
use App\Models\Story;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $products = Product::query()->where('is_active', true)->latest('updated_at')->get();

        $pages = collect([route('home'), route('shop.index')])
            ->map(fn (string $url): array => ['url' => $url, 'date' => $products->first()?->updated_at])
            ->concat([['url' => route('shop.stories'), 'date' => null], ['url' => route('contact'), 'date' => null]])
            ->concat($products->map(fn (Product $product): array => ['url' => $product->url(), 'date' => $product->updated_at]))
            ->concat(Category::query()
                ->where('is_active', true)
                ->whereHas('products', fn (Builder $query) => $query->where('is_active', true))
                ->get()
                ->map(fn (Category $category): array => ['url' => route('shop.index', ['category' => $category->id]), 'date' => null]))
            ->concat(Collection::query()->where('is_active', true)->get()
                ->map(fn (Collection $collection): array => ['url' => route('shop.collection', $collection->slug), 'date' => $collection->updated_at]))
            ->concat(Story::query()->get()
                ->map(fn (Story $story): array => ['url' => route('shop.stories.show', $story), 'date' => $story->updated_at]))
            ->concat(Page::query()->published()->get()
                ->map(fn (Page $page): array => ['url' => route('pages.show', $page->slug), 'date' => $page->updated_at]));

        return response()
            ->view('sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        return response(implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap'),
            '',
        ]))->header('Content-Type', 'text/plain');
    }
}
