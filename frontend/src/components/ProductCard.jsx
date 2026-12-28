import React from 'react';
import { Link } from 'react-router-dom';
import { Heart, ShoppingCart, Lock, ShieldCheck, Package } from 'lucide-react';
import { formatCurrency } from '@shared/utils/formatCurrency';
import { getLowestTierPrice, getProductTiers } from '@shared/utils/wholesalePrice';
import { useCart } from '@shared/context/CartContext';
import { useWishlist } from '@shared/context/WishlistContext';
import { useToast } from './Toast';

const FALLBACK_IMG = 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=600&q=80';

const ProductCard = ({ product }) => {
  const { addToCart, setIsDrawerOpen } = useCart();
  const { isWishlisted, toggleWishlist } = useWishlist();
  const { addToast } = useToast();

  const wishlisted = isWishlisted(product.id);
  const primaryImg =
    product.primary_image?.image_path ||
    product.images?.[0]?.image_path ||
    product.thumbnail_url ||
    FALLBACK_IMG;

  const isLocked = Boolean(product.wholesale_price_locked);
  const tiers = getProductTiers(product, null);
  const hasWholesaleTiers = !isLocked && tiers.length > 0;
  const basePrice = Number(product.effective_price ?? product.sale_price ?? product.price ?? 0);
  const startingPrice = hasWholesaleTiers ? getLowestTierPrice(product) : basePrice;
  const showStrikethroughBase = hasWholesaleTiers && basePrice > startingPrice;
  const moq = Number(product.moq ?? 1);
  const stock = Number(product.stock ?? 0);

  const handleQuickAdd = async (e) => {
    e.preventDefault();
    e.stopPropagation();
    try {
      await addToCart(product.id, 1);
      addToast({
        title: 'Ditambahkan ke Keranjang',
        message: `${product.name} berhasil masuk ke keranjang grosir.`,
        type: 'success',
        action: {
          label: 'Buka Keranjang →',
          onClick: () => setIsDrawerOpen(true),
        },
      });
    } catch (err) {
      addToast({
        title: 'Gagal Menambahkan',
        message: err.message || 'Terjadi kesalahan.',
        type: 'error',
      });
    }
  };

  const handleWishlistClick = (e) => {
    e.preventDefault();
    e.stopPropagation();
    toggleWishlist(product.id);
    addToast({
      title: wishlisted ? 'Dihapus dari Wishlist' : 'Disimpan ke Wishlist',
      message: `${product.name} ${wishlisted ? 'dihapus dari' : 'ditambahkan ke'} daftar simpan.`,
      type: 'info',
    });
  };

  return (
    <article className="product-card group bg-white border border-outline-variant rounded-xl p-4 flex flex-col justify-between gap-3 text-left h-full">
      <div className="flex flex-col gap-2.5">
        {/* Image Container */}
        <Link
          to={`/products/${product.slug}`}
          className="relative block rounded-lg bg-surface-low overflow-hidden border border-outline-variant aspect-[4/3]"
        >
          <img
            src={primaryImg}
            alt={product.name}
            referrerPolicy="no-referrer"
            onError={(e) => {
              e.currentTarget.onerror = null;
              e.currentTarget.src = FALLBACK_IMG;
            }}
            className="product-img w-full h-full object-contain bg-white p-2"
            loading="lazy"
          />

          {/* Top Left Badge: SNI */}
          <div className="absolute top-2.5 left-2.5 flex flex-wrap gap-1 z-10">
            {product.is_sni && (
              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-sni-surface text-sni-text text-[11px] font-bold tracking-wide shadow-xs">
                <ShieldCheck size={12} />
                SNI
              </span>
            )}
          </div>

          {/* Bottom Left Badge: Age Range */}
          {product.age_range && (
            <div className="absolute bottom-2.5 left-2.5 z-10">
              <span className="inline-flex items-center px-2 py-0.5 rounded-md bg-deep-navy/80 text-white text-[11px] font-semibold backdrop-blur-[2px]">
                Usia {product.age_range}
              </span>
            </div>
          )}

          {/* Top Right: Wholesale / Lock badge + Wishlist */}
          <div className="absolute top-2.5 right-2.5 flex items-center gap-1.5 z-10">
            {hasWholesaleTiers && (
              <span className="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-surface text-amber-text text-[11px] font-semibold">
                Harga Grosir
              </span>
            )}
            {isLocked && (
              <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-surface-container text-on-surface-variant text-[11px] font-semibold border border-outline-variant">
                <Lock size={11} />
                Grosir
              </span>
            )}
            <button
              type="button"
              onClick={handleWishlistClick}
              aria-label={wishlisted ? 'Hapus dari wishlist' : 'Simpan ke wishlist'}
              className="w-7 h-7 rounded-full bg-white/95 border border-outline-variant flex items-center justify-center text-outline hover:text-red-600 transition-colors shadow-sm"
            >
              <Heart
                size={13}
                className={wishlisted ? 'fill-red-500 text-red-500 animate-pop' : ''}
              />
            </button>
          </div>
        </Link>

        {/* SKU */}
        <div className="flex items-center justify-between gap-2 text-xs">
          <span className="font-mono font-medium text-on-surface-variant truncate">
            {product.sku || '-'}
          </span>
          {product.category?.name && (
            <span className="text-[11px] text-outline font-medium truncate max-w-[55%]">
              {product.category.name}
            </span>
          )}
        </div>

        {/* Title */}
        <Link
          to={`/products/${product.slug}`}
          className="text-[15px] font-semibold text-deep-navy hover:text-cobalt-blue line-clamp-2 leading-snug transition-colors min-h-[2.6rem]"
        >
          {product.name}
        </Link>

        {/* MOQ & Carton Pack */}
        <div className="flex flex-wrap items-center gap-2 text-xs tabular-nums">
          <span className="inline-flex items-center px-2 py-0.5 rounded-md bg-orange-surface text-orange-text font-semibold">
            Min. {moq} pcs
          </span>
          {product.pcs_per_carton ? (
            <span className="inline-flex items-center gap-1 text-on-surface-variant font-medium">
              <Package size={12} className="text-outline" />
              Isi {product.pcs_per_carton} pcs/dus
            </span>
          ) : null}
        </div>
      </div>

      {/* Price, Stock & Action */}
      <div className="pt-3 border-t border-outline-variant flex flex-col gap-2.5 mt-auto">
        <div className="flex items-baseline justify-between gap-2 tabular-nums">
          <div>
            {hasWholesaleTiers ? (
              <div>
                <p className="text-[17px] font-bold text-cobalt-blue leading-tight">
                  Mulai {formatCurrency(startingPrice)}
                  <span className="text-xs font-medium text-on-surface-variant">/pcs</span>
                </p>
                {showStrikethroughBase && (
                  <p className="text-[11px] text-outline mt-0.5">
                    Normal:{' '}
                    <span className="line-through">{formatCurrency(basePrice)}/pcs</span>
                  </p>
                )}
              </div>
            ) : (
              <div>
                <p className="text-[17px] font-bold text-deep-navy leading-tight">
                  {formatCurrency(startingPrice)}
                  <span className="text-xs font-medium text-on-surface-variant">/pcs</span>
                </p>
                {isLocked && (
                  <p className="text-[11px] font-medium text-amber-text mt-0.5">
                    Login untuk lihat tier grosir
                  </p>
                )}
              </div>
            )}
          </div>
          <span
            className={`text-xs font-semibold shrink-0 ${
              stock <= 0
                ? 'text-red-600'
                : stock <= 10
                  ? 'text-amber-text'
                  : 'text-sni-success'
            }`}
          >
            {stock <= 0 ? 'Habis' : `Stok ${stock}`}
          </span>
        </div>

        <div className="flex items-center gap-2">
          <Link
            to={`/products/${product.slug}`}
            className="flex-1 py-2 px-3 rounded-lg bg-cobalt-soft text-cobalt-dark hover:bg-cobalt-blue hover:text-white text-xs font-semibold text-center transition-colors"
          >
            {hasWholesaleTiers ? 'Lihat Harga Bertingkat' : 'Lihat Detail'}
          </Link>
          <button
            type="button"
            disabled={stock <= 0}
            onClick={handleQuickAdd}
            title="Tambah 1 pcs ke keranjang"
            className="p-2 rounded-lg bg-wholesale-tertiary text-white hover:bg-wholesale-orange disabled:bg-surface-high disabled:text-outline transition-colors shrink-0"
          >
            <ShoppingCart size={15} />
          </button>
        </div>
      </div>
    </article>
  );
};

export default ProductCard;
