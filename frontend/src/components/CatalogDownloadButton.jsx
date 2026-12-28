import React, { useState, useRef, useEffect } from 'react';
import { FileDown, FileSpreadsheet, FileText, ChevronDown } from 'lucide-react';
import catalogApi from '@shared/api/catalog';
import { useToast } from './Toast';

const CatalogDownloadButton = ({ className = '', variant = 'outline', label = 'Download Katalog' }) => {
  const [open, setOpen] = useState(false);
  const [downloading, setDownloading] = useState(null);
  const ref = useRef(null);
  const { addToast } = useToast();

  useEffect(() => {
    const onOutside = (e) => {
      if (ref.current && !ref.current.contains(e.target)) {
        setOpen(false);
      }
    };
    document.addEventListener('mousedown', onOutside);
    return () => document.removeEventListener('mousedown', onOutside);
  }, []);

  const handleDownload = async (format) => {
    setOpen(false);
    setDownloading(format);
    try {
      await catalogApi.exportCatalog(format);
      addToast({
        title: 'Katalog Berhasil Diunduh',
        message: `File katalog format ${format.toUpperCase()} sedang diunduh.`,
        type: 'success',
      });
    } catch (err) {
      addToast({
        title: 'Gagal Mengunduh Katalog',
        message: err?.message || 'Fitur download katalog tidak tersedia saat ini.',
        type: 'error',
      });
    } finally {
      setDownloading(null);
    }
  };

  const buttonClasses =
    variant === 'solid'
      ? 'bg-deep-navy text-white hover:bg-cobalt-dark border border-deep-navy'
      : 'bg-white text-deep-navy hover:bg-surface-low border border-outline-variant hover:border-cobalt-blue';

  return (
    <div className={`relative inline-block ${className}`} ref={ref}>
      <button
        type="button"
        onClick={() => setOpen((prev) => !prev)}
        disabled={!!downloading}
        className={`inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors disabled:opacity-60 ${buttonClasses}`}
      >
        <FileDown size={16} className="text-cobalt-blue shrink-0" />
        <span>
          {downloading ? `Menyiapkan ${downloading.toUpperCase()}...` : label}
        </span>
        <ChevronDown
          size={15}
          className={`transition-transform duration-150 ${open ? 'rotate-180' : ''}`}
        />
      </button>

      {open && (
        <div className="absolute right-0 mt-2 w-56 bg-white border border-outline-variant rounded-xl shadow-lg py-1.5 z-40 animate-fade-in">
          <div className="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide text-outline">
            Pilih Format Katalog
          </div>
          <button
            type="button"
            onClick={() => handleDownload('pdf')}
            className="w-full px-3.5 py-2.5 text-left text-sm font-medium text-deep-navy hover:bg-cobalt-soft hover:text-cobalt-blue flex items-center gap-2.5 transition-colors"
          >
            <FileText size={16} className="text-wholesale-tertiary shrink-0" />
            <div>
              <p className="font-semibold leading-tight">Katalog PDF</p>
              <p className="text-[11px] text-outline">Siap cetak &amp; bagikan WA</p>
            </div>
          </button>
          <button
            type="button"
            onClick={() => handleDownload('xlsx')}
            className="w-full px-3.5 py-2.5 text-left text-sm font-medium text-deep-navy hover:bg-cobalt-soft hover:text-cobalt-blue flex items-center gap-2.5 transition-colors"
          >
            <FileSpreadsheet size={16} className="text-sni-success shrink-0" />
            <div>
              <p className="font-semibold leading-tight">Katalog Excel (.xlsx)</p>
              <p className="text-[11px] text-outline">Lengkap SKU &amp; harga tier</p>
            </div>
          </button>
        </div>
      )}
    </div>
  );
};

export default CatalogDownloadButton;
