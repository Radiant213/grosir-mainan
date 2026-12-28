import React, { useState, useRef, useEffect } from 'react';
import { Link, useNavigate, useLocation } from 'react-router-dom';
import {
  ShoppingCart,
  Heart,
  Search,
  LogOut,
  Menu,
  X,
  LayoutDashboard,
  ArrowRight,
  Truck,
  Store,
  Settings,
} from 'lucide-react';
import { useAuth } from '@shared/context/AuthContext';
import { useCart } from '@shared/context/CartContext';
import { useWishlist } from '@shared/context/WishlistContext';
import { useCms } from '@shared/context/CmsContext';
import productsApi from '@shared/api/products';
import authApi from '@shared/api/auth';
import { formatCurrency } from '@shared/utils/formatCurrency';

const Navbar = () => {
  const navigate = useNavigate();
  const location = useLocation();
  const { user, isAuthenticated, logout } = useAuth();
  const { totalItems, setIsDrawerOpen } = useCart();
  const { totalWishlist } = useWishlist();
  const { settings } = useCms();

  const [searchQuery, setSearchQuery] = useState('');
  const [searchResults, setSearchResults] = useState([]);
  const [isSearching, setIsSearching] = useState(false);
  const [isSearchFocused, setIsSearchFocused] = useState(false);
  const [isMenuOpen, setIsMenuOpen] = useState(false);
  const [isProfileOpen, setIsProfileOpen] = useState(false);

  const profileRef = useRef(null);
  const searchRef = useRef(null);

  const userRole = (user?.role || '').toLowerCase();
  const userEmail = (user?.email || '').toLowerCase();
  const isAdmin =
    userRole === 'admin' ||
    userRole === 'superadmin' ||
    userRole === 'super_admin' ||
    userEmail.startsWith('admin@');

  const brandName = settings?.site_name || 'Toko Grosir Mainan';
  const showAnnouncement =
    settings?.announcement_active !== '0' && settings?.announcement_active !== false;

  useEffect(() => {
    const handleClickOutside = (e) => {
      if (profileRef.current && !profileRef.current.contains(e.target)) {
        setIsProfileOpen(false);
      }
      if (searchRef.current && !searchRef.current.contains(e.target)) {
        setIsSearchFocused(false);
      }
    };
    const handleEsc = (e) => {
      if (e.key === 'Escape') {
        setIsProfileOpen(false);
        setIsSearchFocused(false);
      }
    };
    document.addEventListener('mousedown', handleClickOutside);
    window.addEventListener('keydown', handleEsc);
    return () => {
      document.removeEventListener('mousedown', handleClickOutside);
      window.removeEventListener('keydown', handleEsc);
    };
  }, []);

  useEffect(() => {
    const params = new URLSearchParams(location.search);
    if (location.pathname === '/products') {
      setSearchQuery(params.get('search') || '');
    }
  }, [location.pathname, location.search]);

  useEffect(() => {
    if (!searchQuery.trim() || searchQuery.trim().length < 2) {
      setSearchResults([]);
      return;
    }

    const timer = setTimeout(async () => {
      setIsSearching(true);
      try {
        const res = await productsApi.getProducts({ search: searchQuery.trim(), per_page: 5 });
        setSearchResults(res.data || []);
      } catch (err) {
        console.error('Quick search error:', err);
      } finally {
        setIsSearching(false);
      }
    }, 250);

    return () => clearTimeout(timer);
  }, [searchQuery]);

  const handleSearchSubmit = (e) => {
    e.preventDefault();
    const q = searchQuery.trim();
    setIsSearchFocused(false);
    setIsMenuOpen(false);
    if (q) {
      navigate(`/products?search=${encodeURIComponent(q)}`);
    } else {
      navigate('/products');
    }
  };

  const handleLogout = async () => {
    setIsProfileOpen(false);
    setIsMenuOpen(false);
    try {
      await logout();
    } finally {
      navigate('/', { replace: true });
    }
  };

  const handleOpenPanel = async () => {
    setIsProfileOpen(false);
    setIsMenuOpen(false);
    try {
      const res = await authApi.getPanelLink('admin');
      if (res?.data?.url) {
        window.location.href = res.data.url;
        return;
      }
    } catch (err) {
      console.error('Failed to get admin SSO link:', err);
    }
    window.location.href = '/admin';
  };

  const isCatalogActive = location.pathname === '/products' && !location.search.includes('view=table');
  const isQuickOrderActive = location.pathname === '/products' && location.search.includes('view=table');

  return (
    <header className="sticky top-0 z-40">
      {/* Top Announcement Bar (Deep Navy + Amber icon matching Stitch) */}
      {showAnnouncement && (
        <div
          className="py-2 px-4 sm:px-6 text-xs"
          style={{
            backgroundColor: settings?.announcement_bg_color || '#0F172A',
            color: settings?.announcement_text_color || '#FFFFFF',
          }}
        >
          <div className="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <div className="flex items-center gap-2 font-semibold">
              <Truck size={15} className="text-wholesale-amber shrink-0" />
              <span>
                {settings?.announcement_text ||
                  'Gratis Konsultasi Ongkir Kargo untuk Order Kartonan'}
              </span>
            </div>
            <span className="hidden sm:inline text-slate-200 text-[12px]">
              {settings?.announcement_right_text ||
                settings?.site_tagline ||
                'Portal Grosir B2B • Invoice Resmi PDF'}
            </span>
          </div>
        </div>
      )}

      {/* Main Header */}
      <div className="bg-white border-b border-outline-variant">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3 sm:gap-5">
          {/* Brand */}
          <Link to="/" className="flex items-center gap-2 shrink-0">
            {settings?.site_logo ? (
              <img
                src={settings.site_logo}
                alt={brandName}
                className="h-8 w-auto object-contain shrink-0"
              />
            ) : (
              <svg
                width="34"
                height="34"
                viewBox="0 0 36 36"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                className="w-8 h-8 sm:w-[34px] sm:h-[34px] shrink-0"
                aria-hidden="true"
              >
                <rect width="36" height="36" rx="10" fill="#1D4ED8" />
                <path d="M18 7.5L27 12.6V22.9L18 28L9 22.9V12.6L18 7.5Z" fill="#DBEAFE" fillOpacity="0.24" stroke="#FFFFFF" strokeWidth="1.9" strokeLinejoin="round" />
                <path d="M9.5 12.9L18 17.8L26.5 12.9M18 17.8V27.6" stroke="#FFFFFF" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" />
                <circle cx="26.5" cy="10.2" r="3.2" fill="#F59E0B" />
              </svg>
            )}
            <div className="flex items-center gap-1.5 min-w-0">
              <span className="text-[14px] sm:text-[16px] lg:text-[17px] font-extrabold text-deep-navy tracking-tight whitespace-nowrap">
                {brandName}
              </span>
              <span className="hidden lg:inline-flex items-center text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/80 whitespace-nowrap">
                B2B
              </span>
            </div>
          </Link>

          {/* Desktop Search Bar */}
          <div ref={searchRef} className="hidden md:block flex-1 max-w-xl relative">
            <form onSubmit={handleSearchSubmit} className="relative flex items-center">
              <Search size={16} className="absolute left-3.5 text-outline pointer-events-none" />
              <input
                type="search"
                value={searchQuery}
                onFocus={() => setIsSearchFocused(true)}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Cari produk mainan atau kode SKU..."
                className="w-full pl-10 pr-20 py-2 rounded-lg border border-outline-variant bg-surface-low text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft focus:outline-none transition-colors"
              />
              <button
                type="submit"
                className="absolute right-1.5 px-3 py-1 rounded-md bg-cobalt-blue hover:bg-cobalt-dark text-white text-xs font-semibold transition-colors"
              >
                Cari
              </button>
            </form>

            {/* Quick Search Dropdown */}
            {isSearchFocused && searchQuery.trim().length >= 2 && (
              <div className="absolute top-full left-0 right-0 mt-1.5 bg-white border border-outline-variant rounded-xl shadow-lg overflow-hidden z-50">
                {isSearching ? (
                  <div className="p-4 text-xs text-outline">Mencari produk...</div>
                ) : searchResults.length === 0 ? (
                  <div className="p-4 text-xs text-outline">
                    Tidak ada produk cocok untuk &ldquo;{searchQuery}&rdquo;.
                  </div>
                ) : (
                  <div className="divide-y divide-outline-variant">
                    {searchResults.map((p) => (
                      <button
                        key={p.id}
                        type="button"
                        onClick={() => {
                          setIsSearchFocused(false);
                          navigate(`/products/${p.slug}`);
                        }}
                        className="w-full px-3.5 py-2.5 flex items-center gap-3 hover:bg-surface-low text-left transition-colors"
                      >
                        <img
                          src={
                            p.primary_image?.image_path ||
                            p.thumbnail_url ||
                            'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=100&q=80'
                          }
                          alt={p.name}
                          className="w-10 h-10 rounded-md object-contain bg-surface-low border border-outline-variant shrink-0"
                        />
                        <div className="flex-1 min-w-0">
                          <span className="font-mono text-[11px] text-outline block">
                            {p.sku || '-'}
                          </span>
                          <p className="text-sm font-semibold text-deep-navy truncate">
                            {p.name}
                          </p>
                        </div>
                        <span className="text-xs font-bold text-cobalt-blue tabular-nums shrink-0">
                          {formatCurrency(p.effective_price || p.price)}
                        </span>
                      </button>
                    ))}
                  </div>
                )}
              </div>
            )}
          </div>

          {/* Desktop Navigation & Actions */}
          <nav className="hidden lg:flex items-center gap-2 shrink-0" aria-label="Navigasi utama">
            <Link
              to="/products"
              className={`px-3 py-2 rounded-lg text-sm font-semibold transition-colors ${
                isCatalogActive
                  ? 'bg-cobalt-soft text-cobalt-blue'
                  : 'text-on-surface-variant hover:text-cobalt-blue hover:bg-surface-low'
              }`}
            >
              Katalog Grosir
            </Link>
            <Link
              to="/products?view=table"
              className={`px-3 py-2 rounded-lg text-sm font-semibold transition-colors ${
                isQuickOrderActive
                  ? 'bg-cobalt-soft text-cobalt-blue'
                  : 'text-on-surface-variant hover:text-cobalt-blue hover:bg-surface-low'
              }`}
            >
              Order Cepat
            </Link>

            <Link
              to="/wishlist"
              className="relative p-2 rounded-lg border border-outline-variant text-on-surface-variant hover:text-cobalt-blue hover:bg-surface-low transition-colors"
              title="Wishlist"
            >
              <Heart size={18} />
              {totalWishlist > 0 && (
                <span className="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-cobalt-blue text-white text-[10px] font-bold flex items-center justify-center tabular-nums">
                  {totalWishlist}
                </span>
              )}
            </Link>

            <button
              type="button"
              onClick={() => setIsDrawerOpen(true)}
              className="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-outline-variant bg-white hover:bg-surface-low transition-colors"
            >
              <ShoppingCart size={17} className="text-cobalt-blue" />
              <span className="text-sm font-semibold text-deep-navy">Keranjang</span>
              <span className="inline-flex items-center justify-center min-w-6 h-5 px-1.5 rounded-full bg-wholesale-tertiary text-white text-[11px] font-bold tabular-nums">
                {totalItems}
              </span>
            </button>

            {isAuthenticated ? (
              <div className="relative" ref={profileRef}>
                <button
                  type="button"
                  onClick={() => setIsProfileOpen((prev) => !prev)}
                  className="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-deep-navy text-white hover:opacity-90 text-sm font-semibold transition-opacity"
                >
                  <Store size={16} />
                  <span className="max-w-[110px] truncate">{user?.name?.split(' ')[0] || 'Akun Toko'}</span>
                </button>

                {isProfileOpen && (
                  <div className="absolute right-0 mt-2 w-60 bg-white border border-outline-variant rounded-xl shadow-lg py-1.5 z-50 text-left animate-fade-in">
                    <div className="px-4 py-2.5 border-b border-outline-variant">
                      <p className="text-sm font-bold text-deep-navy truncate">{user?.name}</p>
                      <p className="text-xs text-outline truncate">{user?.email}</p>
                    </div>
                    <Link
                      to="/dashboard"
                      onClick={() => setIsProfileOpen(false)}
                      className="flex items-center gap-2.5 px-4 py-2 text-sm text-on-surface hover:bg-surface-low"
                    >
                      <LayoutDashboard size={15} className="text-cobalt-blue" />
                      <span>Dashboard &amp; Pesanan</span>
                    </Link>
                    {isAdmin && (
                      <button
                        type="button"
                        onClick={handleOpenPanel}
                        className="w-full flex items-center justify-between px-4 py-2.5 text-sm font-semibold text-cobalt-dark bg-cobalt-soft hover:bg-blue-100 my-1"
                      >
                        <span className="flex items-center gap-2">
                          <Settings size={15} />
                          <span>Panel Admin Toko</span>
                        </span>
                        <ArrowRight size={14} />
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={handleLogout}
                      className="w-full flex items-center gap-2.5 px-4 py-2 text-sm text-red-600 hover:bg-red-50 border-t border-outline-variant mt-1"
                    >
                      <LogOut size={15} />
                      <span>Keluar</span>
                    </button>
                  </div>
                )}
              </div>
            ) : (
              <Link
                to="/login"
                className="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-deep-navy text-white hover:opacity-90 text-sm font-semibold transition-opacity"
              >
                <Store size={16} />
                <span>Masuk</span>
              </Link>
            )}
          </nav>

          {/* Mobile Actions */}
          <div className="flex lg:hidden items-center gap-2">
            <button
              type="button"
              onClick={() => setIsDrawerOpen(true)}
              className="relative p-2 rounded-lg border border-outline-variant text-deep-navy"
              aria-label="Keranjang"
            >
              <ShoppingCart size={18} className="text-cobalt-blue" />
              {totalItems > 0 && (
                <span className="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-wholesale-tertiary text-white text-[10px] font-bold flex items-center justify-center tabular-nums">
                  {totalItems}
                </span>
              )}
            </button>
            <button
              type="button"
              onClick={() => setIsMenuOpen((prev) => !prev)}
              className="p-2 rounded-lg border border-outline-variant text-deep-navy"
              aria-label="Menu"
            >
              {isMenuOpen ? <X size={18} /> : <Menu size={18} />}
            </button>
          </div>
        </div>

        {/* Mobile Drawer Menu */}
        {isMenuOpen && (
          <div className="lg:hidden border-t border-outline-variant bg-white px-4 py-4 space-y-3 text-left animate-fade-in">
            <form onSubmit={handleSearchSubmit} className="relative flex items-center">
              <Search size={15} className="absolute left-3 text-outline" />
              <input
                type="search"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Cari mainan atau SKU..."
                className="w-full pl-9 pr-16 py-2 rounded-lg border border-outline-variant bg-surface-low text-sm focus:border-cobalt-blue focus:outline-none"
              />
              <button
                type="submit"
                className="absolute right-1.5 px-2.5 py-1 rounded-md bg-cobalt-blue text-white text-xs font-semibold"
              >
                Cari
              </button>
            </form>

            <div className="flex flex-col gap-1">
              <Link to="/" onClick={() => setIsMenuOpen(false)} className="px-3 py-2 rounded-lg text-sm font-semibold text-deep-navy hover:bg-surface-low">
                Beranda
              </Link>
              <Link to="/products" onClick={() => setIsMenuOpen(false)} className="px-3 py-2 rounded-lg text-sm font-semibold text-deep-navy hover:bg-surface-low">
                Katalog Grosir
              </Link>
              <Link to="/products?view=table" onClick={() => setIsMenuOpen(false)} className="px-3 py-2 rounded-lg text-sm font-semibold text-cobalt-blue bg-cobalt-soft">
                Mode Order Cepat (Tabel Grosir)
              </Link>
              <Link to="/wishlist" onClick={() => setIsMenuOpen(false)} className="px-3 py-2 rounded-lg text-sm font-semibold text-deep-navy hover:bg-surface-low">
                Wishlist ({totalWishlist})
              </Link>
              {isAuthenticated ? (
                <>
                  <Link to="/dashboard" onClick={() => setIsMenuOpen(false)} className="px-3 py-2 rounded-lg text-sm font-semibold text-deep-navy hover:bg-surface-low">
                    Dashboard &amp; Pesanan
                  </Link>
                  {isAdmin && (
                    <button
                      type="button"
                      onClick={handleOpenPanel}
                      className="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold text-cobalt-dark bg-cobalt-soft flex items-center justify-between"
                    >
                      <span>Panel Admin Toko</span>
                      <ArrowRight size={14} />
                    </button>
                  )}
                  <button
                    type="button"
                    onClick={handleLogout}
                    className="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold text-red-600 hover:bg-red-50"
                  >
                    Keluar
                  </button>
                </>
              ) : (
                <Link to="/login" onClick={() => setIsMenuOpen(false)} className="mt-1 px-3 py-2.5 rounded-lg text-sm font-semibold text-center bg-deep-navy text-white">
                  Masuk / Daftar Akun Toko
                </Link>
              )}
            </div>
          </div>
        )}
      </div>
    </header>
  );
};

export default Navbar;
