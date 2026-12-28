/**
 * Wholesale pricing helpers mirroring backend PricingService rules.
 */

export const getProductTiers = (product, variantId = null) => {
  const rawTiers = Array.isArray(product?.price_tiers) ? product.price_tiers : [];
  if (rawTiers.length === 0) return [];

  const variantTiers = variantId
    ? rawTiers.filter((t) => Number(t.variant_id) === Number(variantId))
    : [];

  const source = variantTiers.length > 0
    ? variantTiers
    : rawTiers.filter((t) => !t.variant_id);

  return [...source].sort((a, b) => Number(a.min_qty) - Number(b.min_qty));
};

export const getAppliedTierForQty = (product, qty, variantId = null) => {
  const nQty = Math.max(0, Number(qty) || 0);
  if (nQty < 1) return null;

  const tiers = getProductTiers(product, variantId);
  let matched = null;
  for (const tier of tiers) {
    if (Number(tier.min_qty) <= nQty) {
      matched = tier;
    }
  }
  return matched;
};

export const getEffectiveUnitPriceForQty = (product, qty, variant = null) => {
  const matched = getAppliedTierForQty(product, qty, variant?.id ?? null);
  if (matched) {
    return Number(matched.price);
  }

  if (variant) {
    const vPrice = variant.effective_price ?? variant.sale_price ?? variant.price;
    if (vPrice !== null && vPrice !== undefined && !isNaN(Number(vPrice))) {
      return Number(vPrice);
    }
  }

  return Number(product?.effective_price ?? product?.sale_price ?? product?.price ?? 0);
};

export const getLowestTierPrice = (product) => {
  const base = Number(product?.effective_price ?? product?.sale_price ?? product?.price ?? 0);
  if (product?.wholesale_price_locked) return base;

  const tiers = getProductTiers(product, null);
  if (tiers.length === 0) return base;

  const minTier = Math.min(...tiers.map((t) => Number(t.price)).filter((p) => !isNaN(p) && p > 0));
  return isFinite(minTier) ? minTier : base;
};

export const calculateVolumetricWeightGram = (product) => {
  const l = Number(product?.length_cm);
  const w = Number(product?.width_cm);
  const h = Number(product?.height_cm);
  if (!l || !w || !h || l <= 0 || w <= 0 || h <= 0) return 0;
  return Math.round(((l * w * h) / 6000) * 1000);
};
