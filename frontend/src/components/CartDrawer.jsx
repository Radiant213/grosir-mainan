import React, { useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { X, Trash2, Plus, Minus, ShoppingCart, ArrowRight, Package } from 'lucide-react';
import { useCart } from '@shared/context/CartContext';
import { formatCurrency } from '@shared/utils/formatCurrency';
import { getEffectiveUnitPriceForQty } from '@shared/utils/wholesalePrice';

const FALLBACK_IMG = 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=300&q=80';

const CartDrawer = () => {
  const navigate = useNavigate();
  const {
    items,
    total,
    totalItems,
    isLoading,
    isDrawerOpen,
    setIsDrawerOpen,
    updateQuantity,
    removeItem,
  } = useCart();

  useEffect(() => {
    const handleKeyDown = (e) => {
      if (e.key === 'Escape' && isDrawerOpen) {
        setIsDrawerOpen(false);
      }
    };
    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [isDrawerOpen, setIsDrawerOpen]);

  if (!isDrawerOpen) return null;

  const handleCheckoutClick = () => {
    setIsDrawerOpen(false);
    navigate('/checkout');
  };

  return (
    <div className="fixed inset-0 z-50 flex justify-end">
      <div
        onClick={() => setIsDrawerOpen(false)}
        className="fixed inset-0 bg-deep-navy/45 backdrop-blur-[1px] animate-fade-in"
      />

      <aside className="relative w-[92vw] max-w-md bg-white h-full shadow-2xl border-l border-outline-variant flex flex-col animate-slide-in-right">
        {/* Header */}
        <div className="px-6 py-4 border-b border-outline-variant flex items-center justify-between bg-white">
          <div className="flex items-center gap-2.5 text-left">
            <div className="w-9 h-9 rounded-lg bg-cobalt-blue text-white flex items-center justify-center">
              <ShoppingCart size={18} />
            </div>
            <div>
              <h2 className="text-base font-bold text-deep-navy leading-tight tabular-nums">
                Keranjang Grosir ({totalItems} pcs)
              </h2>
              <p className="text-xs text-on-surface-variant">
                Harga bertingkat otomatis dihitung
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={() => setIsDrawerOpen(false)}
            aria-label="Tutup keranjang"
            className="w-9 h-9 rounded-lg border border-outline-variant flex items-center justify-center text-on-surface-variant hover:bg-surface-low transition-colors"
          >
            <X size={18} />
          </button>
        </div>

        {/* Cart Items */}
        <div className="flex-1 overflow-y-auto p-5 space-y-3">
          {items.length === 0 ? (
            <div className="h-full flex flex-col items-center justify-center text-center py-12">
              <div className="w-14 h-14 rounded-xl bg-surface-container flex items-center justify-center text-outline mb-4">
                <Package size={26} />
              </div>
              <h3 className="text-base font-bold text-deep-navy mb-1">
                Keranjang Masih Kosong
              </h3>
              <p className="text-xs text-on-surface-variant max-w-xs mb-6">
                Pilih mainan dari katalog atau gunakan Mode Order Cepat untuk belanja banyak SKU sekaligus.
              </p>
              <button
                type="button"
                onClick={() => {
                  setIsDrawerOpen(false);
                  navigate('/products?view=table');
                }}
                className="px-5 py-2.5 bg-cobalt-blue hover:bg-cobalt-dark text-white rounded-lg text-sm font-semibold transition-colors"
              >
                Buka Order Cepat
              </button>
            </div>
          ) : (
            items.map((item) => {
              const prod = item.product;
              const img =
                item.variant?.image_url ||
                prod?.primary_image?.image_path ||
                prod?.images?.find((i) => i.is_primary)?.image_path ||
                prod?.images?.[0]?.image_path ||
                prod?.thumbnail_url ||
                FALLBACK_IMG;

              const unitPrice = Number(
                item.unit_price ??
                  getEffectiveUnitPriceForQty(prod, item.quantity, item.variant)
              );
              const lineSubtotal = Number(item.subtotal ?? unitPrice * item.quantity);

              return (
                <div
                  key={item.id}
                  className="p-3.5 rounded-xl border border-outline-variant bg-white flex gap-3 text-left"
                >
                  <img
                    src={img}
                    alt={prod?.name}
                    onError={(e) => {
                      e.currentTarget.onerror = null;
                      e.currentTarget.src = FALLBACK_IMG;
                    }}
                    className="w-16 h-16 rounded-lg object-contain bg-surface-low border border-outline-variant shrink-0 p-1"
                  />

                  <div className="flex-1 min-w-0 flex flex-col justify-between gap-2">
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        {prod?.sku && (
                          <span className="font-mono text-[11px] text-outline block">
                            {prod.sku}
                          </span>
                        )}
                        <h4 className="text-sm font-semibold text-deep-navy line-clamp-2 leading-snug">
                          {prod?.name}
                        </h4>
                        {item.variant && (
                          <span className="inline-block mt-1 text-[11px] font-semibold text-cobalt-dark bg-cobalt-soft px-2 py-0.5 rounded-md">
                            {item.variant.name}
                          </span>
                        )}
                      </div>
                      <button
                        type="button"
                        onClick={() => removeItem(item.id)}
                        className="text-outline hover:text-red-600 p-1 rounded-md hover:bg-red-50 transition-colors shrink-0"
                        title="Hapus item"
                      >
                        <Trash2 size={15} />
                      </button>
                    </div>

                    <div className="flex items-center justify-between gap-2 tabular-nums">
                      <div className="flex items-center border border-outline-variant rounded-lg bg-surface-low">
                        <button
                          type="button"
                          disabled={isLoading || item.quantity <= 1}
                          onClick={() => updateQuantity(item.id, item.quantity - 1)}
                          className="p-1.5 text-on-surface-variant hover:text-deep-navy disabled:opacity-30"
                        >
                          <Minus size={13} />
                        </button>
                        <span className="px-2.5 text-xs font-bold text-deep-navy">
                          {item.quantity}
                        </span>
                        <button
                          type="button"
                          disabled={isLoading}
                          onClick={() => updateQuantity(item.id, item.quantity + 1)}
                          className="p-1.5 text-on-surface-variant hover:text-deep-navy disabled:opacity-30"
                        >
                          <Plus size={13} />
                        </button>
                      </div>

                      <div className="text-right">
                        <p className="text-[11px] text-on-surface-variant">
                          {item.quantity} × {formatCurrency(unitPrice)}
                        </p>
                        <p className="text-sm font-bold text-cobalt-blue">
                          {formatCurrency(lineSubtotal)}
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              );
            })
          )}
        </div>

        {/* Footer */}
        {items.length > 0 && (
          <div className="border-t border-outline-variant p-5 bg-surface-low space-y-3 text-left tabular-nums">
            <div className="flex items-center justify-between">
              <span className="text-sm text-on-surface-variant">Total ({totalItems} pcs)</span>
              <span className="text-xl font-bold text-deep-navy">
                {formatCurrency(total)}
              </span>
            </div>
            <p className="text-xs text-outline">
              Ongkos kirim ekspedisi / kargo dihitung pada halaman checkout.
            </p>
            <button
              type="button"
              onClick={handleCheckoutClick}
              className="w-full py-3 px-4 rounded-lg bg-wholesale-tertiary hover:bg-wholesale-orange text-white text-sm font-semibold flex items-center justify-center gap-2 transition-colors shadow-sm"
            >
              <span>Lanjut ke Checkout Grosir</span>
              <ArrowRight size={16} />
            </button>
          </div>
        )}
      </aside>
    </div>
  );
};

export default CartDrawer;
