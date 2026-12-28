import React from 'react';
import { Link } from 'react-router-dom';
import { Globe, Check } from 'lucide-react';
import { useLanguage } from '@shared/context/LanguageContext';
import { useCms } from '@shared/context/CmsContext';

const formatFooterHeading = (rawName, fallback) => {
  if (!rawName || /^footer\s+kolom\s+\d+/i.test(rawName.trim())) {
    return fallback;
  }
  return rawName;
};

const Footer = () => {
  const { language, setLanguage } = useLanguage();
  const { settings, menus } = useCms();

  const brandName = settings?.site_name || 'Toko Grosir Mainan';
  const showLanguageSwitcher =
    settings?.enable_language_switcher === true ||
    settings?.enable_language_switcher === '1' ||
    settings?.enable_language_switcher === 1;

  const col1Items = menus?.footer_col_1?.items || [
    { label: 'Semua Produk Mainan', url: '/products' },
    { label: 'Mode Order Cepat', url: '/products?view=table' },
    { label: 'Produk Ber-SNI', url: '/products?is_sni=1' },
    { label: 'Wishlist Saya', url: '/wishlist' },
  ];

  const col2Items = menus?.footer_col_2?.items || [
    { label: 'Checkout & Kargo', url: '/checkout' },
    { label: 'Riwayat & Invoice PDF', url: '/dashboard?tab=orders' },
    { label: 'Syarat Grosir & Retur', url: '/pages/returns' },
    { label: 'Bantuan & FAQ', url: '/pages/faq' },
  ];

  const copyrightText = (settings?.copyright_text || `© ${new Date().getFullYear()} ${brandName}. Hak cipta dilindungi.`).replace(
    '{year}',
    new Date().getFullYear()
  );

  return (
    <footer className="bg-white border-t border-outline-variant mt-auto">
      {/* Main Footer Grid */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-8 text-left">
          <div className="md:col-span-2 space-y-3">
            <Link to="/" className="inline-flex items-center gap-2">
              {settings?.site_logo ? (
                <img
                  src={settings.site_logo}
                  alt={brandName}
                  className="h-8 w-auto object-contain shrink-0"
                />
              ) : (
                <svg
                  width="32"
                  height="32"
                  viewBox="0 0 36 36"
                  fill="none"
                  xmlns="http://www.w3.org/2000/svg"
                  className="w-8 h-8 shrink-0"
                  aria-hidden="true"
                >
                  <rect width="36" height="36" rx="10" fill="#1D4ED8" />
                  <path d="M18 7.5L27 12.6V22.9L18 28L9 22.9V12.6L18 7.5Z" fill="#DBEAFE" fillOpacity="0.24" stroke="#FFFFFF" strokeWidth="1.9" strokeLinejoin="round" />
                  <path d="M9.5 12.9L18 17.8L26.5 12.9M18 17.8V27.6" stroke="#FFFFFF" strokeWidth="1.9" strokeLinecap="round" strokeLinejoin="round" />
                  <circle cx="26.5" cy="10.2" r="3.2" fill="#F59E0B" />
                </svg>
              )}
              <span className="text-base sm:text-lg font-extrabold text-deep-navy whitespace-nowrap">{brandName}</span>
              <span className="hidden sm:inline-flex items-center text-[10px] font-bold px-1.5 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200/80 whitespace-nowrap">
                B2B
              </span>
            </Link>
            <p className="text-sm text-on-surface-variant max-w-md leading-relaxed">
              {settings?.footer_about_desc ||
                'Toko Grosir Mainan adalah pusat grosir & distributor mainan anak ber-SNI terpercaya untuk toko mainan, reseller marketplace, sekolah/PAUD, dan pengadaan partai di seluruh Indonesia.'}
            </p>
            {(settings?.site_whatsapp || settings?.site_email || settings?.site_address) && (
              <div className="text-xs text-on-surface-variant space-y-1 tabular-nums">
                {settings?.site_whatsapp && <p>WhatsApp: {settings.site_whatsapp}</p>}
                {settings?.site_email && <p>Email: {settings.site_email}</p>}
                {settings?.site_address && <p>{settings.site_address}</p>}
              </div>
            )}
          </div>

          <div>
            <h4 className="text-sm font-semibold text-deep-navy mb-3">
              {formatFooterHeading(menus?.footer_col_1?.name, 'Katalog Grosir')}
            </h4>
            <ul className="space-y-2 text-sm">
              {col1Items.map((item, idx) => (
                <li key={idx}>
                  <Link
                    to={item.url}
                    target={item.target || '_self'}
                    className="text-on-surface-variant hover:text-cobalt-blue transition-colors"
                  >
                    {item.label}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          <div className="space-y-5">
            <div>
              <h4 className="text-sm font-semibold text-deep-navy mb-3">
                {formatFooterHeading(menus?.footer_col_2?.name, 'Layanan Mitra')}
              </h4>
              <ul className="space-y-2 text-sm">
                {col2Items.map((item, idx) => (
                  <li key={idx}>
                    <Link
                      to={item.url}
                      target={item.target || '_self'}
                      className="text-on-surface-variant hover:text-cobalt-blue transition-colors"
                    >
                      {item.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </div>

            {showLanguageSwitcher && (
              <div>
                <div className="flex items-center gap-1.5 text-xs font-semibold text-deep-navy mb-2">
                  <Globe size={13} className="text-cobalt-blue" />
                  <span>Bahasa</span>
                </div>
                <div className="inline-flex p-1 bg-surface-container border border-outline-variant rounded-lg">
                  <button
                    type="button"
                    onClick={() => setLanguage('id')}
                    className={`flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold transition-colors ${
                      language === 'id' ? 'bg-white text-deep-navy shadow-xs' : 'text-outline hover:text-deep-navy'
                    }`}
                  >
                    <span>ID</span>
                    {language === 'id' && <Check size={11} className="text-cobalt-blue" />}
                  </button>
                  <button
                    type="button"
                    onClick={() => setLanguage('en')}
                    className={`flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold transition-colors ${
                      language === 'en' ? 'bg-white text-deep-navy shadow-xs' : 'text-outline hover:text-deep-navy'
                    }`}
                  >
                    <span>EN</span>
                    {language === 'en' && <Check size={11} className="text-cobalt-blue" />}
                  </button>
                </div>
              </div>
            )}
          </div>
        </div>

        <div className="border-t border-outline-variant mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-outline">
          <p>{copyrightText}</p>
          <p>{settings?.powered_by_text || 'Platform Grosir Mainan B2B • Invoice PDF & Multi-Kurir'}</p>
        </div>
      </div>
    </footer>
  );
};

export default Footer;
