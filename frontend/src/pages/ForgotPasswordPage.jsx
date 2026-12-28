import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, Mail } from 'lucide-react';
import authApi from '@shared/api/auth';
import { useCms } from '@shared/context/CmsContext';
import BrandLogoMark from '../components/BrandLogoMark';

const ForgotPasswordPage = () => {
  const { settings } = useCms();
  const siteName = settings?.site_name || 'Toko Grosir Mainan';

  const [email, setEmail] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [message, setMessage] = useState(null);
  const [error, setError] = useState(null);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setMessage(null);

    try {
      const response = await authApi.forgotPassword(email);
      setMessage(response.message);
    } catch (err) {
      setError(err.message || 'Terjadi kesalahan saat mengirim link reset.');
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
      <div className="max-w-md w-full space-y-6 bg-white p-8 rounded-2xl shadow-sm border border-outline-variant text-left">
        <div className="text-center space-y-2">
          <Link to="/" className="inline-flex items-center justify-center gap-2.5 mx-auto">
            {settings?.site_logo ? (
              <img src={settings.site_logo} alt={siteName} className="h-9 w-auto object-contain" />
            ) : (
              <BrandLogoMark className="w-9 h-9 shrink-0" />
            )}
            <span className="text-lg font-extrabold text-deep-navy tracking-tight whitespace-nowrap">
              {siteName}
            </span>
          </Link>
          <h1 className="pt-1 text-2xl font-extrabold text-deep-navy tracking-tight">
            Lupa Kata Sandi
          </h1>
          <p className="text-xs text-on-surface-variant">
            Masukkan email yang terdaftar di {siteName} untuk menerima tautan reset kata sandi.
          </p>
        </div>

        {error && (
          <div className="p-3 bg-red-50 text-red-700 text-xs rounded-xl border border-red-200 font-medium">
            {error}
          </div>
        )}

        {message && (
          <div className="p-3 bg-emerald-50 text-emerald-700 text-xs rounded-xl border border-emerald-200 font-medium">
            {message}
          </div>
        )}

        <form className="space-y-4" onSubmit={handleSubmit}>
          <div>
            <label htmlFor="email" className="block text-xs font-semibold text-deep-navy mb-1.5">
              Alamat Email
            </label>
            <div className="relative">
              <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-outline">
                <Mail size={16} />
              </div>
              <input
                id="email"
                name="email"
                type="email"
                autoComplete="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
                placeholder="nama@email.com"
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={isSubmitting || !email}
            className="w-full flex justify-center py-3 px-4 rounded-xl shadow-sm text-sm font-semibold text-white bg-[#1D4ED8] hover:bg-[#1E40AF] disabled:bg-slate-400 transition-colors cursor-pointer"
          >
            {isSubmitting ? 'Mengirim...' : 'Kirim Tautan Reset'}
          </button>
        </form>

        <div className="text-center pt-1">
          <Link to="/login" className="inline-flex items-center gap-1.5 text-xs font-semibold text-cobalt-blue hover:text-cobalt-dark hover:underline transition-colors">
            <ArrowLeft size={14} />
            Kembali ke Halaman Login
          </Link>
        </div>
      </div>
    </div>
  );
};

export default ForgotPasswordPage;
