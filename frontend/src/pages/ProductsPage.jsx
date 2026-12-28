import React, { useState, useEffect, useMemo } from 'react';
import { useSearchParams, useLocation, useNavigate, Link } from 'react-router-dom';
import {
  SlidersHorizontal,
  X,
  LayoutGrid,
  Table2,
  ShieldCheck,
  ShoppingBag,
  ShoppingCart,
  Lock,
  Zap,
} from 'lucide-react';
import productsApi from '@shared/api/products';
import categoriesApi from '@shared/api/categories';
import settingsApi from '@shared/api/settings';
import { useCart } from '@shared/context/CartContext';
import { useAuth } from '@shared/context/AuthContext';
import { formatCurrency } from '@shared/utils/formatCurrency';
import {
  getProductTiers,
  getAppliedTierForQty,
  getEffectiveUnitPriceForQty,
} from '@shared/utils/wholesalePrice';
import ProductCard from '../components/ProductCard';
import CatalogDownloadButton from '../components/CatalogDownloadButton';
import { useToast } from '../components/Toast';

const AGE_OPTIONS = ['0-2 Tahun', '3-5 Tahun', '6-8 Tahun', '6+ Tahun', '8+ Tahun', 'Semua Usia'];

const SORT_OPTIONS = [
  { label: 'Terbaru', value: 'created_at_desc', sortBy: 'created_at', sortDir: 'desc' },
  { label: 'Harga Terendah', value: 'price_asc', sortBy: 'price', sortDir: 'asc' },
  { label: 'Harga Tertinggi', value: 'price_desc', sortBy: 'price', sortDir: 'desc' },
  { label: 'Terlaris', value: 'total_sold_desc', sortBy: 'total_sold', sortDir: 'desc' },
];

const FALLBACK_IMG = 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=160&q=80';

const ProductsPage = () => {
  const [searchParams, setSearchParams] = useSearchParams();
  const location = useLocation();
  const navigate = useNavigate();
  const { addToCart, setIsDrawerOpen } = useCart();
  const { isAuthenticated } = useAuth();
  const { addToast } = useToast();

  const [products, setProducts] = useState([]);
  const [categories, setCategories] = useState([]);
  const [publicSettings, setPublicSettings] = useState({ enable_catalog_download: true });
  const [pagination, setPagination] = useState({ current_page: 1, last_page: 1, total: 0 });
  const [isLoading, setIsLoading] = useState(true);
  const [isFilterOpen, setIsFilterOpen] = useState(false);

  // Quick Order quantities map: { [productId]: qty }
  const [quickQtys, setQuickQtys] = useState({});
  const [isBulkAdding, setIsBulkAdding] = useState(false);

  // Filter values from URL
  const viewMode = searchParams.get('view') === 'table' ? 'table' : 'grid';
  const categoryId = searchParams.get('category_id') || '';
  const search = searchParams.get('search') || '';
  const ageRange = searchParams.get('age_range') || '';
  const isSniOnly = searchParams.get('is_sni') === '1';
  const minPrice = searchParams.get('min_price') || '';
  const maxPrice = searchParams.get('max_price') || '';
  const sortBy = searchParams.get('sort_by') || 'created_at';
  const sortDir = searchParams.get('sort_dir') || 'desc';
  const page = Number(searchParams.get('page') || 1);

  const [localMinPrice, setLocalMinPrice] = useState(minPrice);
  const [localMaxPrice, setLocalMaxPrice] = useState(maxPrice);

  useEffect(() => {
    categoriesApi.getCategories().then((cats) => setCategories(cats || [])).catch(() => {});
    settingsApi
      .getPublicSettings()
      .then((s) => {
        if (s) setPublicSettings((prev) => ({ ...prev, ...s }));
      })
      .catch(() => {});
  }, []);

  useEffect(() => {
    const fetchProducts = async () => {
      setIsLoading(true);
      try {
        const res = await productsApi.getProducts({
          category_id: categoryId || undefined,
          search: search || undefined,
          age_range: ageRange || undefined,
          is_sni: isSniOnly ? 1 : undefined,
          min_price: minPrice || undefined,
          max_price: maxPrice || undefined,
          sort_by: sortBy,
          sort_dir: sortDir,
          page,
          per_page: viewMode === 'table' ? 24 : 12,
        });
        setProducts(res.data || []);
        setPagination({
          current_page: res.current_page || 1,
          last_page: res.last_page || 1,
          total: res.total || 0,
        });
      } catch (err) {
        console.error('Error fetching products:', err);
      } finally {
        setIsLoading(false);
      }
    };

    fetchProducts();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }, [location.search, categoryId, search, ageRange, isSniOnly, minPrice, maxPrice, sortBy, sortDir, page, viewMode]);

  const updateFilters = (updates) => {
    const next = new URLSearchParams(searchParams);
    Object.entries(updates).forEach(([k, v]) => {
      if (v === null || v === undefined || v === '') next.delete(k);
      else next.set(k, String(v));
    });
    if (!Object.prototype.hasOwnProperty.call(updates, 'page')) {
      next.delete('page');
    }
    setSearchParams(next);
  };

  const clearAllFilters = () => {
    setLocalMinPrice('');
    setLocalMaxPrice('');
    navigate(viewMode === 'table' ? '/products?view=table' : '/products', { replace: true });
  };

  const handleQtyChange = (productId, rawVal, maxStock) => {
    const parsed = Math.max(0, Math.min(maxStock > 0 ? maxStock : 99999, parseInt(rawVal || '0', 10) || 0));
    setQuickQtys((prev) => ({ ...prev, [productId]: parsed }));
  };

  const quickSummary = useMemo(() => {
    let totalQty = 0;
    let totalRp = 0;
    const selected = [];
    for (const p of products) {
      const qty = Number(quickQtys[p.id] || 0);
      if (qty > 0) {
        const unit = getEffectiveUnitPriceForQty(p, qty);
        totalQty += qty;
        totalRp += unit * qty;
        selected.push({ product: p, qty, unit });
      }
    }
    return { totalQty, totalRp, selected };
  }, [products, quickQtys]);

  const handleBulkAddToCart = async () => {
    if (quickSummary.selected.length === 0) {
      addToast({
        title: 'Belum Ada Jumlah Dipilih',
        message: 'Isi kolom Jumlah (pcs) minimal pada 1 baris produk terlebih dahulu.',
        type: 'info',
      });
      return;
    }

    if (!isAuthenticated) {
      addToast({
        title: 'Perlu Login',
        message: 'Silakan masuk ke akun toko untuk menambahkan produk ke keranjang.',
        type: 'error',
      });
      navigate('/login?redirect=/products?view=table');
      return;
    }

    setIsBulkAdding(true);
    let successCount = 0;
    const errors = [];
    const clearedIds = {};

    try {
      for (const row of quickSummary.selected) {
        try {
          await addToCart(row.product.id, row.qty);
          successCount++;
          clearedIds[row.product.id] = 0;
        } catch (err) {
          errors.push(`${row.product.name}: ${err.message || 'Gagal ditambahkan'}`);
        }
      }

      if (Object.keys(clearedIds).length > 0) {
        setQuickQtys((prev) => ({ ...prev, ...clearedIds }));
      }

      if (successCount > 0) {
        addToast({
          title: `${successCount} SKU Masuk Keranjang`,
          message:
            errors.length > 0
              ? `Sebagian gagal: ${errors.join(' • ')}`
              : 'Harga grosir bertingkat otomatis diterapkan pada keranjang Anda.',
          type: errors.length > 0 ? 'info' : 'success',
        });
        setIsDrawerOpen(true);
      } else if (errors.length > 0) {
        addToast({
          title: 'Gagal Menambahkan ke Keranjang',
          message: errors.join(' • '),
          type: 'error',
        });
      }
    } finally {
      setIsBulkAdding(false);
    }
  };

  const hasActiveFilters = Boolean(categoryId || search || ageRange || isSniOnly || minPrice || maxPrice);
  const enableCatalogDownload = Boolean(publicSettings.enable_catalog_download ?? true);
  const enforceMoq = Boolean(publicSettings.enforce_moq ?? false);

  const renderFilterControls = () => (
    <div className="space-y-5 text-left">
      <div className="flex items-center justify-between pb-3 border-b border-outline-variant">
        <span className="text-base font-semibold text-deep-navy">Filter Katalog</span>
        {hasActiveFilters && (
          <button
            type="button"
            onClick={clearAllFilters}
            className="text-xs font-semibold text-cobalt-blue hover:underline"
          >
            Reset
          </button>
        )}
      </div>

      {/* SNI Toggle */}
      <label className="flex items-center justify-between p-3 rounded-lg bg-surface-low border border-outline-variant cursor-pointer">
        <div>
          <p className="text-sm font-semibold text-deep-navy flex items-center gap-1.5">
            <ShieldCheck size={14} className="text-sni-success" />
            Sertifikasi SNI
          </p>
          <p className="text-xs text-on-surface-variant">Hanya produk ber-SNI</p>
        </div>
        <input
          type="checkbox"
          checked={isSniOnly}
          onChange={(e) => updateFilters({ is_sni: e.target.checked ? '1' : '' })}
          className="h-5 w-5 rounded border-outline-variant text-cobalt-blue focus:ring-cobalt-blue"
        />
      </label>

      {/* Kategori */}
      <div className="space-y-2">
        <p className="text-sm font-semibold text-deep-navy">Kategori</p>
        <div className="space-y-1">
          <button
            type="button"
            onClick={() => updateFilters({ category_id: '' })}
            className={`w-full text-left px-3 py-2 rounded-lg text-sm transition-colors ${
              !categoryId
                ? 'bg-cobalt-soft text-cobalt-dark font-semibold'
                : 'text-on-surface-variant hover:bg-surface-low'
            }`}
          >
            Semua Kategori
          </button>
          {categories.map((cat) => {
            const active = String(categoryId) === String(cat.id);
            return (
              <button
                key={cat.id}
                type="button"
                onClick={() => updateFilters({ category_id: active ? '' : cat.id })}
                className={`w-full text-left px-3 py-2 rounded-lg text-sm flex items-center justify-between transition-colors ${
                  active
                    ? 'bg-cobalt-soft text-cobalt-dark font-semibold'
                    : 'text-on-surface-variant hover:bg-surface-low'
                }`}
              >
                <span className="truncate">{cat.name}</span>
                <span className="text-xs tabular-nums text-outline ml-2">
                  {cat.active_products_count ?? 0}
                </span>
              </button>
            );
          })}
        </div>
      </div>

      {/* Rentang Usia */}
      <div className="space-y-2">
        <p className="text-sm font-semibold text-deep-navy">Rentang Usia</p>
        <div className="flex flex-wrap gap-1.5">
          {AGE_OPTIONS.map((age) => {
            const active = ageRange === age;
            return (
              <button
                key={age}
                type="button"
                onClick={() => updateFilters({ age_range: active ? '' : age })}
                className={`px-3 py-1.5 rounded-full text-xs font-semibold border transition-colors ${
                  active
                    ? 'bg-cobalt-blue text-white border-cobalt-blue'
                    : 'bg-white text-on-surface-variant border-outline-variant hover:border-cobalt-blue'
                }`}
              >
                {age}
              </button>
            );
          })}
        </div>
      </div>

      {/* Rentang Harga */}
      <form
        onSubmit={(e) => {
          e.preventDefault();
          updateFilters({ min_price: localMinPrice, max_price: localMaxPrice });
        }}
        className="space-y-2"
      >
        <p className="text-sm font-semibold text-deep-navy">Rentang Harga (Rp)</p>
        <div className="grid grid-cols-2 gap-2 tabular-nums">
          <input
            type="number"
            min="0"
            placeholder="Min"
            value={localMinPrice}
            onChange={(e) => setLocalMinPrice(e.target.value)}
            className="w-full px-2.5 py-2 rounded-lg border border-outline-variant text-xs focus:border-cobalt-blue focus:outline-none"
          />
          <input
            type="number"
            min="0"
            placeholder="Max"
            value={localMaxPrice}
            onChange={(e) => setLocalMaxPrice(e.target.value)}
            className="w-full px-2.5 py-2 rounded-lg border border-outline-variant text-xs focus:border-cobalt-blue focus:outline-none"
          />
        </div>
        <button
          type="submit"
          className="w-full py-2 rounded-lg bg-deep-navy hover:bg-cobalt-dark text-white text-xs font-semibold transition-colors"
        >
          Terapkan Harga
        </button>
      </form>
    </div>
  );

  return (
    <div className={`max-w-7xl mx-auto px-4 sm:px-6 py-6 ${viewMode === 'table' ? 'pb-28' : 'pb-16'} animate-fade-in`}>
      {/* Header & Controls */}
      <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-6 text-left">
        <div>
          <nav className="flex items-center gap-1.5 text-xs text-on-surface-variant mb-1">
            <Link to="/" className="hover:text-cobalt-blue">Beranda</Link>
            <span>/</span>
            <span className="text-deep-navy font-medium">Katalog Produk Grosir</span>
          </nav>
          <h1 className="text-[26px] sm:text-[28px] font-bold text-deep-navy tracking-tight">
            {search ? `Hasil untuk "${search}"` : 'Katalog Grosir Mainan SNI'}
          </h1>
          <p className="text-xs text-on-surface-variant mt-0.5 tabular-nums">
            Menampilkan {products.length} dari {pagination.total} SKU
            {enforceMoq ? ' • Wajib MOQ aktif' : ' • Bisa beli satuan (MOQ fleksibel)'}
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2.5">
          {enableCatalogDownload && <CatalogDownloadButton />}

          {/* View Toggle */}
          <div className="inline-flex items-center p-1 rounded-lg bg-white border border-outline-variant shadow-xs">
            <button
              type="button"
              onClick={() => updateFilters({ view: 'grid' })}
              className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors ${
                viewMode === 'grid'
                  ? 'bg-cobalt-blue text-white'
                  : 'text-on-surface-variant hover:text-deep-navy'
              }`}
            >
              <LayoutGrid size={14} />
              <span>Tampilan Grid</span>
            </button>
            <button
              type="button"
              onClick={() => updateFilters({ view: 'table' })}
              className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-semibold transition-colors ${
                viewMode === 'table'
                  ? 'bg-cobalt-blue text-white'
                  : 'text-on-surface-variant hover:text-deep-navy'
              }`}
            >
              <Table2 size={14} />
              <span>Mode Order Cepat</span>
            </button>
          </div>
        </div>
      </div>

      {/* Main Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {/* Desktop Sidebar */}
        <aside className="hidden lg:block lg:col-span-3 bg-white border border-outline-variant rounded-xl p-5 shadow-xs">
          {renderFilterControls()}
        </aside>

        {/* Mobile Filter Drawer */}
        {isFilterOpen && (
          <div className="fixed inset-0 z-50 lg:hidden flex">
            <div className="fixed inset-0 bg-deep-navy/45" onClick={() => setIsFilterOpen(false)} />
            <div className="relative w-80 max-w-[85vw] bg-white h-full overflow-y-auto p-5 shadow-2xl">
              <div className="flex justify-end mb-2">
                <button
                  type="button"
                  onClick={() => setIsFilterOpen(false)}
                  className="p-1.5 rounded-lg border border-outline-variant"
                >
                  <X size={16} />
                </button>
              </div>
              {renderFilterControls()}
            </div>
          </div>
        )}

        {/* Catalog Content */}
        <section className="lg:col-span-9 space-y-4">
          {/* Toolbar */}
          <div className="bg-white border border-outline-variant rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-3">
            <button
              type="button"
              onClick={() => setIsFilterOpen(true)}
              className="lg:hidden inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-surface-container text-deep-navy text-xs font-semibold"
            >
              <SlidersHorizontal size={14} />
              <span>Filter</span>
            </button>

            <div className="flex flex-wrap items-center gap-1.5">
              {search && (
                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-deep-navy text-white text-xs font-semibold">
                  &ldquo;{search}&rdquo;
                  <button type="button" onClick={() => updateFilters({ search: '' })}><X size={12} /></button>
                </span>
              )}
              {isSniOnly && (
                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-sni-surface text-sni-text text-xs font-semibold">
                  SNI
                  <button type="button" onClick={() => updateFilters({ is_sni: '' })}><X size={12} /></button>
                </span>
              )}
              {ageRange && (
                <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-cobalt-soft text-cobalt-dark text-xs font-semibold">
                  {ageRange}
                  <button type="button" onClick={() => updateFilters({ age_range: '' })}><X size={12} /></button>
                </span>
              )}
            </div>

            <div className="flex items-center gap-2 ml-auto">
              <label className="text-xs text-outline font-semibold hidden sm:inline">Urutkan:</label>
              <select
                value={`${sortBy}_${sortDir}`}
                onChange={(e) => {
                  const found = SORT_OPTIONS.find((o) => o.value === e.target.value);
                  if (found) updateFilters({ sort_by: found.sortBy, sort_dir: found.sortDir });
                }}
                className="px-3 py-1.5 rounded-lg border border-outline-variant bg-surface-low text-xs font-semibold text-deep-navy focus:border-cobalt-blue focus:outline-none"
              >
                {SORT_OPTIONS.map((opt) => (
                  <option key={opt.value} value={opt.value}>{opt.label}</option>
                ))}
              </select>
            </div>
          </div>

          {isLoading ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
              {[1, 2, 3, 4, 5, 6].map((n) => (
                <div key={n} className="animate-shimmer rounded-xl h-80" />
              ))}
            </div>
          ) : products.length === 0 ? (
            <div className="bg-white border border-outline-variant rounded-xl p-12 text-center space-y-3">
              <SlidersHorizontal size={28} className="text-outline mx-auto" />
              <h3 className="text-base font-bold text-deep-navy">Produk Tidak Ditemukan</h3>
              <p className="text-sm text-on-surface-variant max-w-sm mx-auto">
                Coba ubah filter kategori, usia, atau kata kunci pencarian SKU.
              </p>
              <button
                type="button"
                onClick={clearAllFilters}
                className="px-5 py-2 rounded-lg bg-cobalt-blue text-white text-sm font-semibold"
              >
                Reset Semua Filter
              </button>
            </div>
          ) : viewMode === 'table' ? (
            /* Mode Order Cepat (Tabel Grosir) */
            <div className="bg-white border border-outline-variant rounded-xl shadow-xs overflow-hidden text-left">
              <div className="px-4 py-3 bg-cobalt-soft border-b border-outline-variant flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2 text-sm font-semibold text-cobalt-dark">
                  <Zap size={16} className="text-cobalt-blue shrink-0" />
                  <span>Ketik jumlah pcs per SKU untuk menghitung harga grosir bertingkat otomatis</span>
                </div>
                <span className="text-xs font-medium text-cobalt-dark tabular-nums">
                  {products.length} SKU
                </span>
              </div>

              <div className="overflow-x-auto">
                <table className="w-full text-left border-collapse">
                  <thead>
                    <tr className="bg-surface-low border-b border-outline-variant text-xs font-semibold text-on-surface-variant">
                      <th className="px-4 py-3">Produk &amp; SKU</th>
                      <th className="px-4 py-3">Harga Bertingkat</th>
                      <th className="px-4 py-3 text-right">Stok</th>
                      <th className="px-4 py-3 text-right">Jumlah (pcs)</th>
                      <th className="px-4 py-3 text-right">Subtotal</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-outline-variant tabular-nums">
                    {products.map((p) => {
                      const qty = Number(quickQtys[p.id] || 0);
                      const isLocked = Boolean(p.wholesale_price_locked);
                      const tiers = isLocked ? [] : getProductTiers(p, null);
                      const appliedTier = !isLocked && qty > 0 ? getAppliedTierForQty(p, qty, null) : null;
                      const unitPrice = getEffectiveUnitPriceForQty(p, qty || 1);
                      const subtotal = qty * unitPrice;
                      const basePrice = Number(p.effective_price ?? p.sale_price ?? p.price ?? 0);
                      const img = p.primary_image?.image_path || p.thumbnail_url || FALLBACK_IMG;

                      return (
                        <tr
                          key={p.id}
                          className={`transition-colors ${qty > 0 ? 'bg-cobalt-soft/35' : 'hover:bg-surface-low'}`}
                        >
                          <td className="px-4 py-3">
                            <div className="flex items-center gap-3 min-w-[240px]">
                              <img
                                src={img}
                                alt={p.name}
                                onError={(e) => {
                                  e.currentTarget.onerror = null;
                                  e.currentTarget.src = FALLBACK_IMG;
                                }}
                                className="w-12 h-12 rounded-lg object-contain border border-outline-variant bg-white p-1 shrink-0"
                              />
                              <div className="min-w-0">
                                <div className="flex flex-wrap items-center gap-1.5">
                                  <span className="font-mono text-[11px] text-on-surface-variant">
                                    {p.sku || '-'}
                                  </span>
                                  {p.is_sni && (
                                    <span className="px-1.5 py-0.5 rounded-md bg-sni-surface text-sni-text text-[10px] font-bold">
                                      SNI
                                    </span>
                                  )}
                                  {p.age_range && (
                                    <span className="px-1.5 py-0.5 rounded-md bg-surface-container text-on-surface-variant text-[10px] font-semibold">
                                      {p.age_range}
                                    </span>
                                  )}
                                </div>
                                <Link
                                  to={`/products/${p.slug}`}
                                  className="text-sm font-semibold text-deep-navy hover:text-cobalt-blue line-clamp-1"
                                >
                                  {p.name}
                                </Link>
                                <p className="text-[11px] text-on-surface-variant">
                                  Min. {p.moq ?? 1} pcs
                                  {p.pcs_per_carton ? ` • Isi ${p.pcs_per_carton} pcs/dus` : ''}
                                </p>
                              </div>
                            </div>
                          </td>

                          <td className="px-4 py-3 min-w-[160px]">
                            {isLocked ? (
                              <div className="space-y-0.5 text-xs">
                                <p className="font-semibold text-deep-navy">{formatCurrency(basePrice)}</p>
                                <Link to="/login" className="inline-flex items-center gap-1 text-[11px] text-amber-text font-semibold hover:underline">
                                  <Lock size={10} /> Login utk harga grosir
                                </Link>
                              </div>
                            ) : tiers.length === 0 ? (
                              <span className="text-xs font-semibold text-deep-navy">
                                {formatCurrency(basePrice)}/pcs
                              </span>
                            ) : (
                              <div className="flex flex-col gap-0.5 text-xs">
                                <span
                                  className={
                                    qty > 0 && !appliedTier
                                      ? 'font-bold text-cobalt-blue'
                                      : 'text-on-surface-variant'
                                  }
                                >
                                  1–{Math.max(1, Number(tiers[0].min_qty) - 1)}: {formatCurrency(basePrice)}
                                </span>
                                {tiers.map((tier, tIdx) => {
                                  const nextTier = tiers[tIdx + 1];
                                  const label = nextTier
                                    ? `${tier.min_qty}–${Number(nextTier.min_qty) - 1}`
                                    : `${tier.min_qty}+`;
                                  const isActive = appliedTier && Number(appliedTier.min_qty) === Number(tier.min_qty);
                                  return (
                                    <span
                                      key={tier.id || tIdx}
                                      className={
                                        isActive
                                          ? 'font-bold text-cobalt-blue bg-cobalt-soft px-1.5 py-0.5 rounded-md inline-block w-fit'
                                          : 'text-on-surface-variant'
                                      }
                                    >
                                      {label}: {formatCurrency(tier.price)}
                                    </span>
                                  );
                                })}
                              </div>
                            )}
                          </td>

                          <td className="px-4 py-3 text-right whitespace-nowrap">
                            <span
                              className={`text-xs font-semibold ${
                                p.stock <= 0
                                  ? 'text-red-600'
                                  : p.stock <= 10
                                    ? 'text-amber-text'
                                    : 'text-sni-success'
                              }`}
                            >
                              {p.stock <= 0 ? 'Habis' : `${p.stock} pcs`}
                            </span>
                          </td>

                          <td className="px-4 py-3 text-right">
                            <input
                              type="number"
                              min="0"
                              max={p.stock || 0}
                              disabled={p.stock <= 0}
                              value={qty === 0 ? '' : qty}
                              placeholder="0"
                              onChange={(e) => handleQtyChange(p.id, e.target.value, p.stock)}
                              aria-label={`Jumlah ${p.name}`}
                              className="w-24 text-right px-2.5 py-1.5 rounded-lg border border-outline-variant bg-white text-sm font-semibold text-deep-navy focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft focus:outline-none tabular-nums disabled:bg-surface-container"
                            />
                          </td>

                          <td className="px-4 py-3 text-right whitespace-nowrap">
                            <span
                              className={`text-sm font-bold ${
                                qty > 0 ? 'text-deep-navy' : 'text-outline'
                              }`}
                            >
                              {formatCurrency(subtotal)}
                            </span>
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            </div>
          ) : (
            /* Grid View */
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 items-stretch">
              {products.map((product) => (
                <ProductCard key={product.id} product={product} />
              ))}
            </div>
          )}

          {/* Pagination */}
          {pagination.last_page > 1 && (
            <div className="pt-6 flex items-center justify-center gap-2 tabular-nums">
              {[...Array(pagination.last_page)].map((_, idx) => {
                const pageNum = idx + 1;
                const active = page === pageNum;
                return (
                  <button
                    key={pageNum}
                    type="button"
                    onClick={() => updateFilters({ page: pageNum })}
                    className={`w-9 h-9 rounded-lg text-xs font-semibold transition-colors ${
                      active
                        ? 'bg-cobalt-blue text-white'
                        : 'bg-white border border-outline-variant text-deep-navy hover:border-cobalt-blue'
                    }`}
                  >
                    {pageNum}
                  </button>
                );
              })}
            </div>
          )}
        </section>
      </div>

      {/* Sticky Bottom Quick Order Bar */}
      {viewMode === 'table' && (
        <div className="fixed bottom-0 inset-x-0 z-40 bg-deep-navy text-white border-t border-slate-700 shadow-xl">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3 tabular-nums">
            <div className="flex items-center gap-3 text-left">
              <ShoppingBag size={22} className="text-wholesale-amber shrink-0" />
              <div>
                <p className="text-base sm:text-lg font-bold leading-tight">
                  Total {quickSummary.totalQty} pcs • {formatCurrency(quickSummary.totalRp)}
                </p>
                <p className="text-xs text-slate-300">
                  {quickSummary.selected.length} SKU dipilih • Harga grosir otomatis diterapkan
                </p>
              </div>
            </div>

            <button
              type="button"
              disabled={isBulkAdding || quickSummary.totalQty === 0}
              onClick={handleBulkAddToCart}
              className="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-wholesale-tertiary hover:bg-wholesale-orange disabled:bg-slate-600 text-white text-sm font-semibold transition-colors shadow-sm"
            >
              <ShoppingCart size={16} />
              <span>{isBulkAdding ? 'Memasukkan...' : 'Masukkan Semua ke Keranjang'}</span>
            </button>
          </div>
        </div>
      )}
    </div>
  );
};

export default ProductsPage;
