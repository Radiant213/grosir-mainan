<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use App\Services\Shipping\ShippingRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function __construct(
        protected ShippingRateService $shippingRateService
    ) {}

    /**
     * Calculate volumetric/chargeable weight and return courier/cargo estimates.
     */
    public function rates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination_postal_code' => 'nullable|string|max:10',
            'destination_area_id' => 'nullable|string|max:100',
            'items' => 'nullable|array',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.weight_gram' => 'nullable|numeric|min:0',
            'items.*.length_cm' => 'nullable|numeric|min:0',
            'items.*.width_cm' => 'nullable|numeric|min:0',
            'items.*.height_cm' => 'nullable|numeric|min:0',
        ]);

        $items = [];

        if (! empty($validated['items'])) {
            $productIds = collect($validated['items'])
                ->pluck('product_id')
                ->filter()
                ->unique()
                ->all();

            $products = ! empty($productIds)
                ? Product::whereIn('id', $productIds)->get()->keyBy('id')
                : collect();

            foreach ($validated['items'] as $row) {
                if (! empty($row['product_id']) && isset($products[$row['product_id']])) {
                    $items[] = [
                        'product' => $products[$row['product_id']],
                        'quantity' => (int) $row['quantity'],
                    ];
                } else {
                    $items[] = $row;
                }
            }
        } else {
            $user = $request->user('sanctum') ?? $request->user();
            if ($user) {
                $cart = Cart::where('user_id', $user->id)
                    ->with('items.product')
                    ->first();

                if ($cart) {
                    $items = $cart->items;
                }
            }
        }

        if (empty($items) || (is_countable($items) && count($items) === 0)) {
            return response()->json([
                'message' => 'Tidak ada item untuk dihitung ongkirnya.',
            ], 422);
        }

        $result = $this->shippingRateService->getRates($validated, $items);

        return response()->json($result);
    }

    /**
     * Search destination areas / postal codes.
     */
    public function areas(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:100',
        ]);

        $areas = $this->shippingRateService->searchAreas((string) ($validated['q'] ?? ''));

        return response()->json([
            'driver' => config('shipping.driver', 'mock'),
            'data' => $areas,
        ]);
    }
}
