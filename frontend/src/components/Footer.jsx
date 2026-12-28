import React from 'react';
import { Link } from 'react-router-dom';
import { ShieldCheck, Truck, BarChart3, FileText, Globe, Check, Package } from 'lucide-react';
import { useLanguage } from '@shared/context/LanguageContext';
import { useCms } from '@shared/context/CmsContext';

const Footer = () => {
  const { language, setLanguage } = useLanguage();
  const { settings, menus } = useCms();

  const brandName = settings?.site_name || 'GrosirMainan';

  const col1Items = menus?.footer_col_1?.items || [
    { label: 'Katalog & Harga Grosir', url: '/products' },
    { label: 'Mode Order Cepat', url: '/products?view=table' },
    { label: 'Produk Ber-SNI', url: '/products?is_sni=1' },
    { label: 'Wishlist Saya', url: '/wishlist' },
  ];

  const col2Items = menus?.footer_col_2?.items || [
    { label: 'Checkout & Kargo', url: '/checkout' },
    { label: 'Riwayat & Invoice PDF', url: '/dashboard?tab=orders' },
    { label: 'Syarat Grosir & Retur', url: '/pages/terms' },
    { label: 'FAQ', url: '/pages/faq' },
  ];

  const copyrightText = (settings?.copyright_text || `© ${new Date().getFullYear()} ${brandName}. Hak cipta dilindungi.`).replace(
    '{year}',
    new Date().getFullYear()
  );

  return (
    <footer className="bg-white border-t border-outline-variant mt-auto">
      {/* Trust Strip matching Stitch */}
      <div className="bg-cobalt-soft border-b border-outline-variant">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-5 grid grid-cols-2 lg:grid-cols-4 gap-4 text-left">
          <div className="flex items-center gap-3">
            <ShieldCheck size={24} className="text-cobalt-blue shrink-0" />
            <div>
              <p className="text-sm font-semibold text-cobalt-dark">Produk Ber-SNI</p>
              <p className="text-xs text-on-surface-variant">Aman &amp; resmi untuk toko ritel</p>
            </div>
          </div>
          <div className="flex items-center gap-3">
            <BarChart3 size={24} className="text-cobalt-blue shrink-0" />
            <div>
              <p className="text-sm font-semibold text-cobalt-dark">Harga Bertingkat Grosir</p>
              <p className="text-xs text-on-surface-variant">Makin banyak makin hemat</p>
            </div>
          </div>
          <div className="flex items-center gap-3">
            <Truck size={24} className="text-cobalt-blue shrink-0" />
            <div>
              <p className="text-sm font-semibold text-cobalt-dark">Support Kargo &amp; Ekspedisi</p>
              <p className="text-xs text-on-surface-variant">JNE JTR, Indah &amp; Sentral Cargo</p>
            </div>
          </div>
          <div className="flex items-center gap-3">
            <FileText size={24} className="text-cobalt-blue shrink-0" />
            <div>
              <p className="text-sm font-semibold text-cobalt-dark">Invoice Resmi PDF</p>
              <p className="text-xs text-on-surface-variant">Otomatis terbit untuk pembukuan</p>
            </div>
          </div>
        </div>
      </div>

      {/* Main Footer Grid */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-8 text-left">
          <div className="md:col-span-2 space-y-3">
            <Link to="/" className="inline-flex items-center gap-2">
              <div className="w-8 h-8 rounded-lg bg-cobalt-blue text-white flex items-center justify-center">
                <Package size={18} />
              </div>
              <span className="text-lg font-bold text-deep-navy">{brandName}</span>
              <span className="text-[11px] font-semibold px-1.5 py-0.5 rounded-md bg-cobalt-soft text-cobalt-dark">
                B2B
              </span>
            </Link>
            <p className="text-sm text-on-surface-variant max-w-md leading-relaxed">
              {settings?.footer_about_desc ||
                'Distributor grosir mainan anak ber-SNI terpercaya untuk toko mainan, reseller marketplace, dan pengadaan institusi di seluruh Indonesia.'}
            </p>
            {(settings?.site_whatsapp || settings?.site_email) && (
              <div className="text-xs text-on-surface-variant space-y-1 tabular-nums">
                {settings?.site_whatsapp && <p>WhatsApp: {settings.site_whatsapp}</p>}
                {settings?.site_email && <p>Email: {settings.site_email}</p>}
                {settings?.site_address && <p>{settings.site_address}</p>}
              </div>
            )}
          </div>

          <div>
            <h4 className="text-sm font-semibold text-deep-navy mb-3">
              {menus?.footer_col_1?.name || 'Layanan B2B'}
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
                {menus?.footer_col_2?.name || 'Bantuan & Info'}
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
          </div>
        </div>

        <div className="border-t border-outline-variant mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-outline">
          <p>{copyrightText}</p>
          <p>Platform Grosir Mainan B2B • Invoice PDF &amp; Multi-Kurir</p>
        </div>
      </div>
    </footer>
  );
};

export default Footer;
