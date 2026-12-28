<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductPriceTier;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

class PricingService
{
    /**
     * Find the highest matching price tier (min_qty <= $quantity).
     * Prefers variant-specific tiers when $variant is provided, falling back to product-level tiers.
     */
    public function getAppliedTier(Product $product, int $quantity, ?ProductVariant $variant = null): ?ProductPriceTier
    {
        if ($quantity < 1) {
            return null;
        }

        $tiers = $this->loadProductTiers($product);
        if ($tiers->isEmpty()) {
            return null;
        }

        if ($variant) {
            $variantTier = $tiers
                ->where('variant_id', $variant->id)
                ->where('min_qty', '<=', $quantity)
                ->sortByDesc('min_qty')
                ->first();

            if ($variantTier) {
                return $variantTier;
            }
        }

        return $tiers
            ->whereNull('variant_id')
            ->where('min_qty', '<=', $quantity)
            ->sortByDesc('min_qty')
            ->first();
    }

    /**
     * Calculate the effective unit price for a given product/variant and quantity.
     * Uses the highest matching price tier (min_qty <= qty), otherwise falls back to effective base price.
     */
    public function getEffectiveUnitPrice(Product $product, int $quantity, ?ProductVariant $variant = null): float
    {
        $tier = $this->getAppliedTier($product, $quantity, $variant);
        if ($tier) {
            return (float) $tier->price;
        }

        return (float) ($variant?->effective_price ?? $product->effective_price);
    }

    /**
     * Validate product MOQ only when the `enforce_moq` setting is enabled.
     *
     * @throws \Exception
     */
    public function validateQuantityForMoq(Product $product, int $quantity): void
    {
        $enforceMoq = (bool) Setting::getValue('enforce_moq', false);
        $moq = max(1, (int) ($product->moq ?? 1));

        if ($enforceMoq && $quantity < $moq) {
            throw new \Exception("Minimum pembelian untuk {$product->name} adalah {$moq} pcs.");
        }
    }

    /**
     * Determine whether wholesale price tiers should be visible to the given user.
     */
    public function isWholesalePriceVisible(?Authenticatable $user): bool
    {
        $visibility = (string) Setting::getValue('wholesale_price_visibility', 'public');

        if ($visibility === 'auth_only') {
            return $user !== null;
        }

        return true;
    }

    /**
     * Apply wholesale visibility rules to a Product model before returning via API.
     */
    public function applyWholesaleVisibility(Product $product, ?Authenticatable $user): Product
    {
        $visible = $this->isWholesalePriceVisible($user);
        $product->setAttribute('wholesale_price_locked', ! $visible);

        if (! $visible) {
            $product->setRelation('priceTiers', collect());
        } elseif (! $product->relationLoaded('priceTiers')) {
            $product->load('priceTiers');
        }

        return $product;
    }

    /**
     * Calculate cargo volumetric weight in grams using standard divisor 6000.
     */
    public function calculateVolumetricWeightGram(Product $product): ?float
    {
        if (! $product->length_cm || ! $product->width_cm || ! $product->height_cm) {
            return null;
        }

        $volumetricKg = ((float) $product->length_cm * (float) $product->width_cm * (float) $product->height_cm) / 6000;

        return round($volumetricKg * 1000, 2);
    }

    /**
     * @return Collection<int, ProductPriceTier>
     */
    protected function loadProductTiers(Product $product): Collection
    {
        if ($product->relationLoaded('priceTiers')) {
            return $product->getRelation('priceTiers');
        }

        return $product->priceTiers()->get();
    }
}
