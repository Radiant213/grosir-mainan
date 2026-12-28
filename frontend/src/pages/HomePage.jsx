import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import {
  ArrowRight,
  Zap,
  ShieldCheck,
  BarChart3,
  Truck,
  FileText,
  ChevronRight,
  Table2,
  CheckCircle2,
  MessageCircle,
  Boxes,
} from 'lucide-react';
import productsApi from '@shared/api/products';
import categoriesApi from '@shared/api/categories';
import settingsApi from '@shared/api/settings';
import { useCms } from '@shared/context/CmsContext';
import ProductCard from '../components/ProductCard';
import CatalogDownloadButton from '../components/CatalogDownloadButton';

const AGE_PILLS = ['0-2 Tahun', '3-5 Tahun', '6-8 Tahun', '6+ Tahun'];

const buildWhatsappLink = (rawNumber, brandName) => {
  const digits = String(rawNumber || '').replace(/\D+/g, '');
  if (!digits) return '';
  const normalized = digits.startsWith('0') ? `62${digits.slice(1)}` : digits;
  const text = encodeURIComponent(
    `Halo admin ${brandName}, saya ingin konsultasi daftar harga partai besar / paket usaha grosir mainan.`
  );
  return `https://wa.me/${normalized}?text=${text}`;
};

const HeroSlider = ({ heroBanners, featuredProducts }) => {
  const [currentIndex, setCurrentIndex] = useState(0);

  useEffect(() => {
    if (!heroBanners || heroBanners.length <= 1) return;
    const interval = setInterval(() => {
      setCurrentIndex((prev) => (prev + 1) % heroBanners.length);
    }, 5000);
    return () => clearInterval(interval);
  }, [heroBanners]);

  if (!heroBanners || heroBanners.length === 0) {
    const spotlight = featuredProducts?.[0];
    const spotlightImg =
      spotlight?.primary_image?.image_path ||
      spotlight?.thumbnail_url ||
      'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=1000&q=80';

    return (
      <div className="rounded-xl overflow-hidden border border-outline-variant bg-surface-low shadow-sm">
        <img
          src={spotlightImg}
          alt={spotlight?.name || 'Koleksi grosir mainan anak SNI'}
          className="w-full h-72 sm:h-80 object-cover"
        />
        {spotlight && (
          <div className="px-4 py-3 bg-white border-t border-outline-variant flex items-center justify-between gap-3">
            <div className="min-w-0 text-left">
              <span className="font-mono text-[11px] text-outline block">
                {spotlight.sku || 'UNGGULAN'}
              </span>
              <p className="text-sm font-semibold text-deep-navy truncate">
                {spotlight.name}
              </p>
            </div>
            <Link
              to={`/products/${spotlight.slug}`}
              className="px-3 py-1.5 rounded-lg bg-cobalt-soft text-cobalt-dark hover:bg-cobalt-blue hover:text-white text-xs font-semibold shrink-0 transition-colors"
            >
              Detail
            </Link>
          </div>
        )}
      </div>
    );
  }

  const current = heroBanners[currentIndex] || heroBanners[0];

  return (
    <div className="relative rounded-xl overflow-hidden border border-outline-variant bg-deep-navy shadow-sm">
      <Link to={current.link || '/products'} className="block group">
        <img
          src={current.image}
          alt={current.alt_text || current.title || 'Banner Grosir'}
          className="w-full h-72 sm:h-80 object-cover transition-transform duration-300 group-hover:scale-[1.02]"
        />
        {(current.title || current.subtitle) && (
          <div className="absolute inset-x-0 bottom-0 p-5 bg-gradient-to-t from-deep-navy/90 via-deep-navy/50 to-transparent text-left text-white">
            {current.title && (
              <h3 className="text-lg font-bold leading-snug">{current.title}</h3>
            )}
            {current.subtitle && (
              <p className="text-xs text-slate-200 mt-1 line-clamp-2">{current.subtitle}</p>
            )}
          </div>
        )}
      </Link>

      {heroBanners.length > 1 && (
        <div className="absolute top-3 right-3 flex items-center gap-1.5 bg-deep-navy/50 px-2.5 py-1 rounded-full">
          {heroBanners.map((_, idx) => (
            <button
              key={idx}
              type="button"
              onClick={() => setCurrentIndex(idx)}
              aria-label={`Slide ${idx + 1}`}
              className={`h-1.5 rounded-full transition-all ${
                idx === currentIndex ? 'w-5 bg-wholesale-amber' : 'w-1.5 bg-white/60'
              }`}
            />
          ))}
        </div>
      )}
    </div>
  );
};

const HomePage = () => {
  const { settings, homepageSections, banners, heroBanners, promoBanners } = useCms();

  const [featuredProducts, setFeaturedProducts] = useState([]);
  const [bestSellers, setBestSellers] = useState([]);
  const [newArrivals, setNewArrivals] = useState([]);
  const [categories, setCategories] = useState([]);
  const [publicSettings, setPublicSettings] = useState({ enable_catalog_download: true });
  const [activeTab, setActiveTab] = useState('featured');
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    const fetchData = async () => {
      try {
        const [featured, sellers, arrivals, cats, pubSettings] = await Promise.all([
          productsApi.getFeaturedProducts(),
          productsApi.getBestSellers(),
          productsApi.getNewArrivals(),
          categoriesApi.getCategories(),
          settingsApi.getPublicSettings().catch(() => null),
        ]);
        setFeaturedProducts(featured || []);
        setBestSellers(sellers || []);
        setNewArrivals(arrivals || []);
        setCategories(cats || []);
        if (pubSettings) {
          setPublicSettings((prev) => ({ ...prev, ...pubSettings }));
        }
      } catch (err) {
        console.error('Error loading homepage data:', err);
      } finally {
        setIsLoading(false);
      }
    };

    fetchData();
  }, []);

  const brandName = settings?.site_name || 'Toko Grosir Mainan';
  const waHref = buildWhatsappLink(
    publicSettings.whatsapp_admin_number || settings?.site_whatsapp || '',
    brandName
  );

  const getDisplayedProducts = (limit = 6) => {
    let list = featuredProducts;
    if (activeTab === 'bestsellers') list = bestSellers;
    if (activeTab === 'new') list = newArrivals;
    return list.slice(0, limit);
  };

  const activeSections =
    homepageSections && homepageSections.length > 0
      ? homepageSections.filter((s) => s.is_active)
      : [
          { type: 'hero', config: {} },
          { type: 'categories', config: {} },
          { type: 'product_showcase', config: {} },
          { type: 'promo_strip', config: {} },
          { type: 'brand_story', config: {} },
          { type: 'newsletter', config: {} },
        ];

  const enableCatalogDownload = Boolean(publicSettings.enable_catalog_download ?? true);

  const renderSection = (section, idx) => {
    const config = section.config || {};

    switch (section.type) {
      case 'hero':
        return (
          <React.Fragment key={section.id || idx}>
            <section className="bg-white border-b border-outline-variant">
              <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 lg:py-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div className="lg:col-span-6 space-y-4 text-left">
                  <div className="flex flex-wrap items-center gap-2">
                    <span className="inline-flex items-center px-2.5 py-1 rounded-full bg-amber-surface text-amber-text text-xs font-semibold">
                      {config.badge || 'GROSIR & PARTAI SNI'}
                    </span>
                    <span className="text-xs font-semibold text-cobalt-blue">
                      Harga Bertingkat Transparan
                    </span>
                  </div>

                  <h1 className="text-[28px] sm:text-[36px] lg:text-[40px] font-extrabold text-deep-navy leading-[1.18] tracking-tight">
                    {config.title || 'Kulakan Mainan Anak SNI Harga Pabrik untuk Toko & Reseller'}
                  </h1>

                  <p className="text-sm sm:text-[15px] text-on-surface-variant leading-relaxed max-w-xl">
                    {config.subtitle ||
                      'Beli satuan atau partai dus-dusan dengan harga grosir bertingkat otomatis. Dukungan ekspedisi reguler, kargo volumetrik, dan Invoice resmi PDF.'}
                  </p>

                  <div className="flex flex-wrap items-center gap-3 pt-2">
                    <Link
                      to={config.cta_primary_link || '/products'}
                      className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg bg-wholesale-tertiary hover:bg-wholesale-orange text-white text-sm font-semibold transition-colors shadow-sm"
                    >
                      <span>{config.cta_primary_text || 'Lihat Katalog Grosir'}</span>
                      <ArrowRight size={16} />
                    </Link>

                    <Link
                      to="/products?view=table"
                      className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg bg-cobalt-blue hover:bg-cobalt-dark text-white text-sm font-semibold transition-colors"
                    >
                      <Zap size={16} />
                      <span>Order Cepat</span>
                    </Link>

                    {enableCatalogDownload && (
                      <CatalogDownloadButton variant="outline" />
                    )}
                  </div>
                </div>

                <div className="lg:col-span-6">
                  <HeroSlider heroBanners={heroBanners} featuredProducts={featuredProducts} />
                </div>
              </div>
            </section>

            {/* Stitch Trust Strip */}
            <section className="bg-cobalt-soft border-b border-outline-variant">
              <div className="max-w-7xl mx-auto px-4 sm:px-6 py-4 grid grid-cols-2 lg:grid-cols-4 gap-4 text-left">
                <div className="flex items-center gap-2.5">
                  <ShieldCheck size={22} className="text-cobalt-blue shrink-0" />
                  <div>
                    <p className="text-sm font-semibold text-cobalt-dark">Produk Ber-SNI</p>
                    <p className="text-xs text-on-surface-variant">Aman &amp; resmi untuk ritel</p>
                  </div>
                </div>
                <div className="flex items-center gap-2.5">
                  <BarChart3 size={22} className="text-cobalt-blue shrink-0" />
                  <div>
                    <p className="text-sm font-semibold text-cobalt-dark">Harga Bertingkat Grosir</p>
                    <p className="text-xs text-on-surface-variant">Makin banyak makin hemat</p>
                  </div>
                </div>
                <div className="flex items-center gap-2.5">
                  <Truck size={22} className="text-cobalt-blue shrink-0" />
                  <div>
                    <p className="text-sm font-semibold text-cobalt-dark">Support Kargo &amp; Ekspedisi</p>
                    <p className="text-xs text-on-surface-variant">JTR, Indah &amp; Sentral Cargo</p>
                  </div>
                </div>
                <div className="flex items-center gap-2.5">
                  <FileText size={22} className="text-cobalt-blue shrink-0" />
                  <div>
                    <p className="text-sm font-semibold text-cobalt-dark">Invoice Resmi PDF</p>
                    <p className="text-xs text-on-surface-variant">Otomatis terbit per pesanan</p>
                  </div>
                </div>
              </div>
            </section>
          </React.Fragment>
        );

      case 'categories':
        return (
          <section key={section.id || idx} className="max-w-7xl mx-auto px-4 sm:px-6 pt-10 pb-2 text-left space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="text-[22px] font-bold text-deep-navy">
                {config.title || 'Kategori & Kelompok Usia'}
              </h2>
              <Link
                to="/products"
                className="inline-flex items-center gap-1 text-sm font-semibold text-cobalt-blue hover:underline"
              >
                <span>Semua Produk</span>
                <ChevronRight size={16} />
              </Link>
            </div>

            <div className="space-y-2.5">
              <p className="text-xs font-semibold uppercase tracking-wide text-outline">
                Kategori Mainan
              </p>
              <div className="flex flex-wrap items-center gap-2">
                <Link
                  to="/products"
                  className="px-4 py-2 rounded-full bg-cobalt-blue text-white text-sm font-semibold transition-colors"
                >
                  Semua Kategori
                </Link>
                {categories.slice(0, config.limit || 8).map((cat) => (
                  <Link
                    key={cat.id}
                    to={`/products?category_id=${cat.id}`}
                    className="px-4 py-2 rounded-full bg-white border border-outline-variant text-deep-navy hover:border-cobalt-blue hover:text-cobalt-blue text-sm font-semibold transition-colors"
                  >
                    {cat.name}
                  </Link>
                ))}
              </div>
            </div>

            <div className="space-y-2.5 pt-1">
              <p className="text-xs font-semibold uppercase tracking-wide text-outline">
                Pilih Berdasarkan Usia
              </p>
              <div className="flex flex-wrap items-center gap-2">
                {AGE_PILLS.map((age) => (
                  <Link
                    key={age}
                    to={`/products?age_range=${encodeURIComponent(age)}`}
                    className="px-4 py-1.5 rounded-full bg-cobalt-soft border border-cobalt-blue/20 text-cobalt-dark hover:bg-cobalt-blue hover:text-white text-sm font-semibold transition-colors"
                  >
                    {age}
                  </Link>
                ))}
              </div>
            </div>
          </section>
        );

      case 'product_showcase': {
        const limit = config.limit ? Number(config.limit) : 6;
        const showTabs = config.show_tabs !== false;

        return (
          <section key={section.id || idx} className="max-w-7xl mx-auto px-4 sm:px-6 py-8 text-left">
            <div className="flex flex-wrap items-end justify-between gap-4 mb-6">
              <div>
                <h2 className="text-[22px] font-bold text-deep-navy">
                  {config.title || 'Produk Grosir Pilihan'}
                </h2>
                <p className="text-sm text-on-surface-variant mt-0.5">
                  {config.subtitle || 'Stok siap kirim dengan harga bertingkat otomatis.'}
                </p>
              </div>

              <div className="flex flex-wrap items-center gap-3">
                {showTabs && (
                  <div className="inline-flex p-1 rounded-lg bg-surface-container border border-outline-variant">
                    <button
                      type="button"
                      onClick={() => setActiveTab('featured')}
                      className={`px-3 py-1.5 rounded-md text-xs font-semibold transition-colors ${
                        activeTab === 'featured' ? 'bg-white text-deep-navy shadow-xs' : 'text-on-surface-variant'
                      }`}
                    >
                      Unggulan
                    </button>
                    <button
                      type="button"
                      onClick={() => setActiveTab('bestsellers')}
                      className={`px-3 py-1.5 rounded-md text-xs font-semibold transition-colors ${
                        activeTab === 'bestsellers' ? 'bg-white text-deep-navy shadow-xs' : 'text-on-surface-variant'
                      }`}
                    >
                      Terlaris
                    </button>
                    <button
                      type="button"
                      onClick={() => setActiveTab('new')}
                      className={`px-3 py-1.5 rounded-md text-xs font-semibold transition-colors ${
                        activeTab === 'new' ? 'bg-white text-deep-navy shadow-xs' : 'text-on-surface-variant'
                      }`}
                    >
                      Terbaru
                    </button>
                  </div>
                )}

                <Link
                  to="/products?view=table"
                  className="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-outline-variant bg-white hover:border-cobalt-blue text-sm font-semibold text-cobalt-blue transition-colors"
                >
                  <Table2 size={16} />
                  <span>Buka Mode Order Cepat</span>
                </Link>
              </div>
            </div>

            {isLoading ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                {[1, 2, 3, 4, 5, 6].map((n) => (
                  <div key={n} className="animate-shimmer rounded-xl h-96" />
                ))}
              </div>
            ) : getDisplayedProducts(limit).length === 0 ? (
              <div className="bg-white border border-outline-variant rounded-xl p-10 text-center text-sm text-on-surface-variant">
                Belum ada produk aktif yang tersedia.
              </div>
            ) : (
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
                {getDisplayedProducts(limit).map((product) => (
                  <ProductCard key={product.id} product={product} />
                ))}
              </div>
            )}
          </section>
        );
      }

      case 'promo_strip': {
        const activeBanners =
          promoBanners && promoBanners.length > 0 ? promoBanners : banners;
        if (!activeBanners || activeBanners.length === 0) return null;

        return (
          <section key={section.id || idx} className="max-w-7xl mx-auto px-4 sm:px-6 py-6">
            <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
              {activeBanners.slice(0, 2).map((banner) => (
                <Link
                  key={banner.id}
                  to={banner.link || '/products'}
                  className="group relative rounded-xl overflow-hidden h-56 border border-outline-variant shadow-sm block text-left"
                >
                  <img
                    src={banner.image}
                    alt={banner.alt_text || banner.title || 'Promo'}
                    className="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
                  />
                  <div className="absolute inset-0 bg-gradient-to-t from-deep-navy/85 via-deep-navy/35 to-transparent" />
                  <div className="absolute bottom-5 left-5 right-5 text-white space-y-1">
                    <h3 className="text-lg font-bold">{banner.title}</h3>
                    {banner.subtitle && (
                      <p className="text-xs text-slate-200 line-clamp-2">{banner.subtitle}</p>
                    )}
                    {banner.cta_text && (
                      <span className="inline-flex items-center gap-1 text-xs font-semibold text-wholesale-amber pt-1">
                        <span>{banner.cta_text}</span>
                        <ArrowRight size={13} />
                      </span>
                    )}
                  </div>
                </Link>
              ))}
            </div>
          </section>
        );
      }

      case 'brand_story': {
        const defaultPoints = [
          {
            title: 'Harga Transparan Langsung Gudang',
            description: 'Tier harga grosir otomatis tanpa markup tersembunyi.',
          },
          {
            title: 'Packing Aman + Opsi Kargo Hemat',
            description: 'Dukungan JNE JTR, Indah Cargo, Sentral Cargo & konfirmasi ongkir manual.',
          },
          {
            title: 'Invoice PDF Resmi & Support Reseller',
            description: 'Setiap order otomatis menghasilkan invoice formal siap cetak.',
          },
        ];

        const rawPoints = Array.isArray(config.points) && config.points.length > 0 ? config.points : defaultPoints;
        const points = rawPoints
          .map((p) => {
            if (typeof p === 'string') return { title: p, description: '' };
            const title = (p?.title || p?.text || '').trim();
            const description = (p?.description || '').trim();
            return title ? { title, description } : null;
          })
          .filter(Boolean);
        const safePoints = points.length > 0 ? points : defaultPoints;

        const rawBadge = config.badge || `Kenapa ${brandName}?`;
        const safeBadge = /radiant/i.test(rawBadge) ? `Kenapa ${brandName}?` : rawBadge;

        return (
          <section key={section.id || idx} className="max-w-7xl mx-auto px-4 sm:px-6 py-6">
            <div className="bg-deep-navy text-white rounded-xl p-8 lg:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center text-left">
              <div className="lg:col-span-7 space-y-4">
                <span className="inline-block px-2.5 py-1 rounded-md bg-cobalt-blue text-white text-xs font-semibold uppercase tracking-wide">
                  {safeBadge}
                </span>
                <h2 className="text-2xl sm:text-3xl font-bold leading-snug">
                  {config.title || 'Supplier Mainan Praktis untuk Pengadaan Rutin'}
                </h2>
                <p className="text-sm text-slate-300 leading-relaxed max-w-xl">
                  {config.subtitle ||
                    'Kelola kulakan toko lebih cepat melalui Mode Order Cepat, cek ongkir volumetrik real-time, dan unduh invoice pembukuan otomatis.'}
                </p>
                <div className="space-y-3 pt-1">
                  {safePoints.map((point, pIdx) => (
                    <div key={pIdx} className="flex items-start gap-2.5">
                      <CheckCircle2 size={17} className="text-wholesale-amber shrink-0 mt-0.5" />
                      <div className="leading-snug">
                        <p className="text-sm font-semibold text-white">{point.title}</p>
                        {point.description && (
                          <p className="text-xs text-slate-300 mt-0.5">{point.description}</p>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              </div>
              <div className="lg:col-span-5 flex flex-col gap-3">
                <Link
                  to={config.cta_link || '/products?view=table'}
                  className="w-full py-3.5 px-5 rounded-lg bg-wholesale-tertiary hover:bg-wholesale-orange text-white text-sm font-semibold text-center transition-colors"
                >
                  {config.cta_text || 'Mulai Order Cepat Sekarang'}
                </Link>
                <Link
                  to="/register"
                  className="w-full py-3.5 px-5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-sm font-semibold text-center border border-white/20 transition-colors"
                >
                  Daftar Akun Toko / Reseller
                </Link>
              </div>
            </div>
          </section>
        );
      }

      case 'newsletter': {
        const isLegacyNewsletter = /diskon\s*15%|buletin/i.test(`${config.title || ''} ${config.subtitle || ''}`);
        const ctaTitle = !config.title || isLegacyNewsletter
          ? 'Butuh Daftar Harga Partai Besar atau Konsultasi Paket Usaha?'
          : config.title;
        const ctaSubtitle = !config.subtitle || isLegacyNewsletter
          ? 'Unduh katalog harga grosir lengkap (PDF/Excel) atau hubungi admin kami via WhatsApp untuk rekomendasi stok terbaik toko Anda.'
          : config.subtitle;

        return (
          <section key={section.id || idx} className="max-w-4xl mx-auto px-4 sm:px-6 py-10 text-center">
            <div className="bg-white border border-outline-variant rounded-xl p-8 sm:p-10 shadow-sm space-y-4">
              <div className="w-12 h-12 rounded-xl bg-cobalt-soft text-cobalt-blue flex items-center justify-center mx-auto">
                <Boxes size={24} />
              </div>
              <h2 className="text-xl sm:text-2xl font-bold text-deep-navy max-w-2xl mx-auto leading-snug">
                {ctaTitle}
              </h2>
              <p className="text-sm text-on-surface-variant max-w-xl mx-auto leading-relaxed">
                {ctaSubtitle}
              </p>
              <div className="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                {enableCatalogDownload && (
                  <CatalogDownloadButton
                    variant="solid"
                    label="Download Katalog Harga (PDF/XLSX)"
                  />
                )}
                {waHref ? (
                  <a
                    href={waHref}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors"
                  >
                    <MessageCircle size={17} />
                    <span>Hubungi Admin via WhatsApp</span>
                  </a>
                ) : (
                  <Link
                    to="/pages/contact"
                    className="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors"
                  >
                    <MessageCircle size={17} />
                    <span>Hubungi Admin via WhatsApp</span>
                  </Link>
                )}
              </div>
            </div>
          </section>
        );
      }

      default:
        return null;
    }
  };

  return (
    <div className="pb-12 animate-fade-in">
      {activeSections.map((section, idx) => renderSection(section, idx))}
    </div>
  );
};

export default HomePage;
