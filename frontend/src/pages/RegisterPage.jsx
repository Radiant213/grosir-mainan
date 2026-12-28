import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Lock, Mail, User, Phone, ArrowRight } from 'lucide-react';
import { useAuth } from '@shared/context/AuthContext';
import { useCms } from '@shared/context/CmsContext';
import { useLanguage } from '@shared/context/LanguageContext';
import BrandLogoMark from '../components/BrandLogoMark';
import GoogleLoginButton from '../components/GoogleLoginButton';

const RegisterPage = () => {
  const { t } = useLanguage();
  const { settings } = useCms();
  const navigate = useNavigate();
  const { register } = useAuth();

  const siteName = settings?.site_name || 'Toko Grosir Mainan';

  const [formData, setFormData] = useState({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
  });

  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');

  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.name]: e.target.value });
  };

  const handleRegisterSubmit = async (e) => {
    e.preventDefault();
    if (formData.password !== formData.password_confirmation) {
      setErrorMessage('Konfirmasi kata sandi tidak cocok.');
      return;
    }

    setIsLoading(true);
    setErrorMessage('');

    try {
      await register(formData);
      navigate('/');
    } catch (err) {
      setErrorMessage(err.message || 'Gagal mendaftarkan akun. Pastikan email belum pernah terdaftar.');
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="min-h-[80vh] flex items-center justify-center px-4 sm:px-6 lg:px-8 py-12">
      <div className="max-w-md w-full space-y-6 bg-white border border-outline-variant rounded-2xl p-8 shadow-sm text-left">
        {/* Header Brand */}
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
          <h1 className="text-2xl font-extrabold text-deep-navy tracking-tight pt-1">
            {t('auth_reg_title')}
          </h1>
          <p className="text-xs text-on-surface-variant">
            Daftar akun {siteName} untuk akses harga grosir dan riwayat invoice resmi.
          </p>
        </div>

        {/* Google OAuth Login Button */}
        <div className="space-y-4">
          <GoogleLoginButton onError={(msg) => setErrorMessage(msg)} />

          <div className="flex items-center gap-3">
            <div className="flex-1 h-px bg-slate-200" />
            <span className="text-[11px] font-bold text-slate-400 uppercase tracking-wider whitespace-nowrap">
              {t('auth_or_divider')}
            </span>
            <div className="flex-1 h-px bg-slate-200" />
          </div>
        </div>

        {errorMessage && (
          <div className="p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl font-medium">
            {errorMessage}
          </div>
        )}

        <form onSubmit={handleRegisterSubmit} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">{t('auth_name')}</label>
            <div className="relative">
              <User className="absolute left-3 top-2.5 text-outline" size={16} />
              <input
                type="text"
                name="name"
                required
                value={formData.name}
                onChange={handleChange}
                placeholder="Nama lengkap / nama toko"
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
              />
            </div>
          </div>

          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">{t('auth_email')}</label>
            <div className="relative">
              <Mail className="absolute left-3 top-2.5 text-outline" size={16} />
              <input
                type="email"
                name="email"
                required
                value={formData.email}
                onChange={handleChange}
                placeholder="nama@email.com"
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
              />
            </div>
          </div>

          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">{t('auth_phone')}</label>
            <div className="relative">
              <Phone className="absolute left-3 top-2.5 text-outline" size={16} />
              <input
                type="tel"
                name="phone"
                value={formData.phone}
                onChange={handleChange}
                placeholder="081234567890"
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
              />
            </div>
          </div>

          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">{t('auth_password')}</label>
            <div className="relative">
              <Lock className="absolute left-3 top-2.5 text-outline" size={16} />
              <input
                type="password"
                name="password"
                required
                minLength={8}
                value={formData.password}
                onChange={handleChange}
                placeholder="Minimal 8 karakter"
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
              />
            </div>
          </div>

          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">{t('auth_password_confirm')}</label>
            <div className="relative">
              <Lock className="absolute left-3 top-2.5 text-outline" size={16} />
              <input
                type="password"
                name="password_confirmation"
                required
                minLength={8}
                value={formData.password_confirmation}
                onChange={handleChange}
                placeholder="Ulangi kata sandi"
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={isLoading}
            className="w-full py-3 px-4 bg-[#1D4ED8] hover:bg-[#1E40AF] disabled:bg-slate-400 text-white font-semibold text-sm rounded-xl flex items-center justify-center gap-2 shadow-sm transition-colors cursor-pointer"
          >
            <span>{isLoading ? 'Memproses...' : t('auth_reg_btn')}</span>
            <ArrowRight size={15} />
          </button>
        </form>

        <div className="text-center text-xs text-on-surface-variant pt-1">
          {t('auth_has_account')}{' '}
          <Link
            to="/login"
            className="font-semibold text-cobalt-blue hover:text-cobalt-dark underline transition-colors"
          >
            {t('nav_login')}
          </Link>
        </div>
      </div>
    </div>
  );
};

export default RegisterPage;
