import React, { useState, useEffect } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { Lock, Mail, ArrowRight } from 'lucide-react';
import { useAuth } from '@shared/context/AuthContext';
import { useCms } from '@shared/context/CmsContext';
import { useLanguage } from '@shared/context/LanguageContext';
import authApi from '@shared/api/auth';
import BrandLogoMark from '../components/BrandLogoMark';
import GoogleLoginButton from '../components/GoogleLoginButton';

const LoginPage = () => {
  const { t } = useLanguage();
  const { settings } = useCms();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const { login } = useAuth();

  const siteName = settings?.site_name || 'Toko Grosir Mainan';
  const redirect = searchParams.get('redirect') || '/';

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');

  useEffect(() => {
    const token = searchParams.get('token');
    const error = searchParams.get('error');
    const verified = searchParams.get('verified');

    if (verified) {
      setSuccessMessage('Email Anda telah berhasil diverifikasi! Silakan login.');
    }

    if (error) {
      setErrorMessage(decodeURIComponent(error));
    }

    if (token) {
      localStorage.setItem('auth_token', token);
      window.location.href = redirect;
    }
  }, [searchParams, redirect]);

  const handleLoginSubmit = async (e) => {
    e.preventDefault();
    setIsLoading(true);
    setErrorMessage('');

    try {
      const res = await login({ email, password });

      if (res?.user?.role === 'admin') {
        try {
          const ssoRes = await authApi.getPanelLink('admin');
          if (ssoRes?.data?.url) {
            window.location.href = ssoRes.data.url;
            return;
          }
        } catch (ssoErr) {
          console.error('SSO error, fallback to direct panel:', ssoErr);
        }
        window.location.href = '/admin';
        return;
      }

      navigate(redirect);
    } catch (err) {
      setErrorMessage(err.message || 'Email atau password salah.');
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="min-h-[75vh] flex items-center justify-center px-4 sm:px-6 lg:px-8 py-12">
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
            {t('auth_login_title')}
          </h1>
          <p className="text-xs text-on-surface-variant">
            Masuk ke akun {siteName} Anda untuk melanjutkan transaksi.
          </p>
        </div>

        {/* Google OAuth Button */}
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

        {successMessage && (
          <div className="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-xl font-medium">
            {successMessage}
          </div>
        )}

        {errorMessage && (
          <div className="p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl font-medium">
            {errorMessage}
          </div>
        )}

        {/* Form */}
        <form onSubmit={handleLoginSubmit} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">
              {t('auth_email')}
            </label>
            <div className="relative">
              <Mail className="absolute left-3 top-2.5 text-outline" size={16} />
              <input
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="nama@email.com"
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
              />
            </div>
          </div>

          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">
              {t('auth_password')}
            </label>
            <div className="relative">
              <Lock className="absolute left-3 top-2.5 text-outline" size={16} />
              <input
                type="password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="••••••••"
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
              />
            </div>
            <div className="flex justify-end mt-1.5">
              <Link
                to="/forgot-password"
                className="text-xs font-semibold text-cobalt-blue hover:text-cobalt-dark hover:underline transition-colors"
              >
                Lupa Kata Sandi?
              </Link>
            </div>
          </div>

          <button
            type="submit"
            disabled={isLoading}
            className="w-full py-3 px-4 bg-[#1D4ED8] hover:bg-[#1E40AF] disabled:bg-slate-400 text-white font-semibold text-sm rounded-xl flex items-center justify-center gap-2 shadow-sm transition-colors cursor-pointer"
          >
            <span>{isLoading ? 'Memproses...' : t('auth_login_btn')}</span>
            <ArrowRight size={15} />
          </button>
        </form>

        <div className="text-center text-xs text-on-surface-variant pt-1">
          {t('auth_no_account')}{' '}
          <Link
            to="/register"
            className="font-semibold text-cobalt-blue hover:text-cobalt-dark underline transition-colors"
          >
            {t('auth_register_link')}
          </Link>
        </div>
      </div>
    </div>
  );
};

export default LoginPage;
