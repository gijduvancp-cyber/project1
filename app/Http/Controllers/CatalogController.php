<?php

namespace App\Http\Controllers;

use App\Domain\Reports\ManagementReport;
use App\Domain\Reports\ReportPeriod;
use App\Domain\Storefront\PublicCatalog;
use App\Models\Brand;
use App\Models\Color;
use App\Models\Size;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

final class CatalogController
{
    public function home(): View
    {
        $now = now(ReportPeriod::TIMEZONE)->startOfMonth();
        $period = ReportPeriod::fromDates($now->copy()->subMonth()->toDateString(), $now->copy()->subDay()->toDateString());
        $rank = app(ManagementReport::class)->bestSellers($period)->pluck('id')->all();
        $best = $rank ? PublicCatalog::cards()->whereKey($rank)->get()->keyBy('id') : collect();

        return view('store.home', [
            'categories' => PublicCatalog::categories()->orderBy('sort_order')->limit(12)->get(),
            'new' => PublicCatalog::cards()->limit(8)->get(),
            'sale' => PublicCatalog::cards(['sale' => true])->limit(4)->get(),
            'best' => collect($rank)->map(fn ($id) => $best->get($id))->filter()->take(4),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|integer|min:1', 'brand' => 'nullable|integer|min:1',
            'color' => 'nullable|integer|min:1', 'size' => 'nullable|integer|min:1',
            'min' => ['nullable', 'regex:/\A\d{1,16}(?:\.\d{1,2})?\z/'],
            'max' => ['nullable', 'regex:/\A\d{1,16}(?:\.\d{1,2})?\z/'],
            'stock' => 'nullable|boolean', 'sale' => 'nullable|boolean',
            'sort' => 'nullable|in:new,low,high',
        ]);

        return view('store.catalog', [
            'products' => PublicCatalog::cards($filters)->paginate(24)->withQueryString(),
            'filters' => $filters,
            'facets' => [
                'category' => ['Kategoriya', PublicCatalog::categories()->orderBy('name')->pluck('name', 'id')],
                'brand' => ['Brend', Brand::active()->orderBy('name')->pluck('name', 'id')],
                'color' => ['Rang', Color::orderBy('name')->pluck('name', 'id')],
                'size' => ['Razmer', Size::orderBy('sort_order')->pluck('name', 'id')],
            ],
        ]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => 'required|string|min:2|max:100'])['q'];
        $results = PublicCatalog::cards(['q' => $term])->limit(6)->get()->map(function ($product): array {
            $image = $product->productColors->flatMap->images->sortByDesc('is_primary')->first();

            return [
                'name' => $product->name,
                'url' => route('store.product', $product->slug),
                'image' => $image ? Storage::disk(config('catalog.image_disk'))->url($image->path) : null,
            ];
        });

        return response()->json($results);
    }

    public function show(Request $request, string $slug): View
    {
        $product = PublicCatalog::products()->where('slug', $slug)->with([
            'category', 'brand',
            'discounts' => fn ($query) => $query->currentlyActive()->orderByDesc('starts_at')->orderByDesc('id')->limit(1),
            'productColors' => fn ($query) => $query->whereHas('variants', fn ($variants) => $variants->active())
                ->with(['color', 'variants' => fn ($variants) => $variants->active()->with(['inventory', 'size'])]),
        ])->firstOrFail();
        $color = $product->productColors->firstWhere('id', (int) $request->query('color')) ?? $product->productColors->first();
        $variant = $color?->variants->firstWhere('id', (int) $request->query('variant'));
        $color?->load(['images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id')]);

        return view('store.product', [
            'product' => $product, 'color' => $color, 'variant' => $variant,
            'related' => PublicCatalog::cards(['category' => $product->category_id])->whereKeyNot($product->id)->limit(4)->get(),
        ]);
    }

    public function wishlist(Request $request): View
    {
        $slugs = $request->validate(['saved' => 'nullable|array|max:50', 'saved.*' => 'string|max:191'])['saved'] ?? [];

        return view('store.wishlist', ['products' => PublicCatalog::cards()->whereIn('slug', $slugs)->get()]);
    }

    public function sitemap(): Response
    {
        return response()->view('store.sitemap', [
            'products' => PublicCatalog::products()->select(['id', 'slug', 'updated_at'])->lazyById(),
        ])->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
