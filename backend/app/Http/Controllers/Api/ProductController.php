<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cms\HomepageSection;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        protected PricingService $pricingService
    ) {}

    /**
     * List products with search, filter, and sort.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();

        $query = Product::query()
            ->active()
            ->with(['primaryImage', 'category', 'priceTiers'])
            ->withCount('wishlists');

        // Search
        $query->search($request->input('search'));

        // Filters
        $query->byCategory($request->input('category_id'));
        $query->priceRange(
            $request->input('min_price') ? (float) $request->input('min_price') : null,
            $request->input('max_price') ? (float) $request->input('max_price') : null,
        );
        $query->minRating($request->input('min_rating'));

        if ($request->has('is_featured')) {
            $query->featured();
        }

        if ($request->filled('age_range')) {
            $query->where('age_range', $request->input('age_range'));
        }

        if ($request->filled('is_sni') && filter_var($request->input('is_sni'), FILTER_VALIDATE_BOOLEAN)) {
            $query->where('is_sni', true);
        }

        // Sort & Relevance Ranking
        if ($request->filled('search') && !$request->has('sort_by')) {
            $s = trim($request->input('search'));
            $query->orderByRaw("
                CASE 
                    WHEN products.name = ? THEN 1
                    WHEN products.name LIKE ? THEN 2
                    WHEN products.name LIKE ? THEN 3
                    ELSE 4
                END ASC, products.total_sold DESC, products.avg_rating DESC
            ", [$s, "{$s}%", "%{$s}%"]);
        } else {
            $sortBy = $request->input('sort_by', 'created_at');
            $sortDir = $request->input('sort_dir', 'desc');
            $allowedSorts = ['created_at', 'price', 'name', 'avg_rating', 'total_sold'];

            if (in_array($sortBy, $allowedSorts)) {
                $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
            }
        }

        $perPage = min((int) $request->input('per_page', 12), 50);
        $products = $query->paginate($perPage);

        $wishlistedIds = $user
            ? $user->wishlists()->pluck('product_id')->toArray()
            : [];

        $products->getCollection()->transform(function ($product) use ($user, $wishlistedIds) {
            if ($user) {
                $product->is_wishlisted = in_array($product->id, $wishlistedIds);
            }
            return $this->pricingService->applyWholesaleVisibility($product, $user);
        });

        return response()->json($products);
    }

    /**
     * Get single product by slug.
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();

        $product = Product::where('slug', $slug)
            ->active()
            ->with([
                'images',
                'variants' => fn($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'priceTiers',
                'category',
                'reviews' => fn($q) => $q->with('user')->latest()->take(10),
            ])
            ->withCount(['reviews', 'wishlists'])
            ->firstOrFail();

        // Check wishlist status for authenticated user
        $product->is_wishlisted = false;
        if ($user) {
            $product->is_wishlisted = $user
                ->wishlists()
                ->where('product_id', $product->id)
                ->exists();
        }

        $this->pricingService->applyWholesaleVisibility($product, $user);

        // Get related products (same category)
        $relatedProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->active()
            ->with(['primaryImage', 'priceTiers'])
            ->inRandomOrder()
            ->take(8)
            ->get()
            ->map(fn ($related) => $this->pricingService->applyWholesaleVisibility($related, $user));

        return response()->json([
            'product' => $product,
            'related_products' => $relatedProducts,
        ]);
    }

    /**
     * Get featured products for homepage.
     * Supports manual product pinning configured from CMS Atur Beranda.
     */
    public function featured(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $showcase = HomepageSection::where('type', 'product_showcase')->first();
        $config = $showcase?->config ?? [];
        $selectionMode = $config['selection_mode'] ?? 'auto';
        $pinnedIds = $config['pinned_product_ids'] ?? [];

        if ($selectionMode === 'manual' && !empty($pinnedIds) && is_array($pinnedIds)) {
            $products = Product::whereIn('id', $pinnedIds)
                ->active()
                ->with(['primaryImage', 'category', 'priceTiers'])
                ->get()
                ->sortBy(fn ($p) => array_search($p->id, $pinnedIds))
                ->values()
                ->map(fn ($p) => $this->pricingService->applyWholesaleVisibility($p, $user));

            if ($products->isNotEmpty()) {
                return response()->json(['data' => $products]);
            }
        }

        $limit = (int) ($config['limit'] ?? 8);
        if ($limit < 1) {
            $limit = 8;
        }

        $products = Product::active()
            ->featured()
            ->with(['primaryImage', 'category', 'priceTiers'])
            ->orderBy('total_sold', 'desc')
            ->take($limit)
            ->get();

        if ($products->isEmpty()) {
            $products = Product::active()
                ->with(['primaryImage', 'category', 'priceTiers'])
                ->orderBy('total_sold', 'desc')
                ->take($limit)
                ->get();
        }

        $products = $products->map(fn ($p) => $this->pricingService->applyWholesaleVisibility($p, $user));

        return response()->json(['data' => $products]);
    }

    /**
     * Get best selling products.
     */
    public function bestSellers(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $products = Product::active()
            ->with(['primaryImage', 'priceTiers'])
            ->orderBy('total_sold', 'desc')
            ->take(8)
            ->get()
            ->map(fn ($p) => $this->pricingService->applyWholesaleVisibility($p, $user));

        return response()->json(['data' => $products]);
    }

    /**
     * Get new arrivals.
     */
    public function newArrivals(Request $request): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $products = Product::active()
            ->with(['primaryImage', 'priceTiers'])
            ->latest()
            ->take(8)
            ->get()
            ->map(fn ($p) => $this->pricingService->applyWholesaleVisibility($p, $user));

        return response()->json(['data' => $products]);
    }
}
