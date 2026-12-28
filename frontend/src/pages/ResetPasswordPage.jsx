import React, { useState, useEffect } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { Lock, Eye, EyeOff } from 'lucide-react';
import authApi from '@shared/api/auth';
import { useCms } from '@shared/context/CmsContext';
import { useToast } from '../components/Toast';
import BrandLogoMark from '../components/BrandLogoMark';

const ResetPasswordPage = () => {
  const { settings } = useCms();
  const siteName = settings?.site_name || 'Toko Grosir Mainan';

  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const { showToast } = useToast();

  const token = searchParams.get('token');
  const email = searchParams.get('email');

  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (!token || !email) {
      setError('Tautan reset kata sandi tidak valid. Silakan minta tautan baru.');
    }
  }, [token, email]);

  const handleSubmit = async (e) => {
    e.preventDefault();

    if (password !== passwordConfirmation) {
      setError('Konfirmasi kata sandi tidak cocok.');
      return;
    }

    if (password.length < 8) {
      setError('Kata sandi minimal 8 karakter.');
      return;
    }

    setIsSubmitting(true);
    setError(null);

    try {
      const response = await authApi.resetPassword({
        token,
        email,
        password,
        password_confirmation: passwordConfirmation,
      });

      showToast(response.message, 'success');
      navigate('/login');
    } catch (err) {
      setError(err.message || 'Terjadi kesalahan saat mengatur ulang kata sandi.');
    } finally {
      setIsSubmitting(false);
    }
  };

  if (!token || !email) {
    return (
      <div className="min-h-[80vh] flex flex-col items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div className="max-w-md w-full space-y-5 bg-white p-8 rounded-2xl shadow-sm border border-outline-variant text-center">
          <div className="text-red-600 font-bold">Tautan Tidak Valid</div>
          <p className="text-sm text-on-surface-variant">
            Tautan reset kata sandi tidak valid atau tidak lengkap. Silakan minta tautan baru.
          </p>
          <Link
            to="/forgot-password"
            className="inline-block py-2.5 px-6 bg-[#1D4ED8] hover:bg-[#1E40AF] text-white font-semibold rounded-xl text-sm transition-colors"
          >
            Minta Tautan Baru
          </Link>
        </div>
      </div>
    );
  }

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
            Buat Kata Sandi Baru
          </h1>
          <p className="text-xs text-on-surface-variant">
            Masukkan kata sandi baru untuk akun <strong>{email}</strong>
          </p>
        </div>

        {error && (
          <div className="p-3 bg-red-50 text-red-700 text-xs rounded-xl border border-red-200 font-medium">
            {error}
          </div>
        )}

        <form className="space-y-4" onSubmit={handleSubmit}>
          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">
              Kata Sandi Baru
            </label>
            <div className="relative">
              <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-outline">
                <Lock size={16} />
              </div>
              <input
                type={showPassword ? 'text' : 'password'}
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="w-full pl-9 pr-11 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
                placeholder="Minimal 8 karakter"
              />
              <button
                type="button"
                onClick={() => setShowPassword(!showPassword)}
                className="absolute inset-y-0 right-0 pr-3 flex items-center text-outline hover:text-deep-navy"
              >
                {showPassword ? <EyeOff size={16} /> : <Eye size={16} />}
              </button>
            </div>
          </div>

          <div>
            <label className="block text-xs font-semibold text-deep-navy mb-1.5">
              Konfirmasi Kata Sandi Baru
            </label>
            <div className="relative">
              <div className="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-outline">
                <Lock size={16} />
              </div>
              <input
                type={showPassword ? 'text' : 'password'}
                required
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
                className="w-full pl-9 pr-3 py-2.5 bg-surface-low border border-outline-variant rounded-xl text-sm text-deep-navy placeholder:text-outline focus:bg-white focus:outline-none focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft transition-colors"
                placeholder="Ketik ulang kata sandi baru"
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={isSubmitting || !password || !passwordConfirmation}
            className="w-full flex justify-center py-3 px-4 rounded-xl shadow-sm text-sm font-semibold text-white bg-[#1D4ED8] hover:bg-[#1E40AF] disabled:bg-slate-400 transition-colors cursor-pointer"
          >
            {isSubmitting ? 'Menyimpan...' : 'Simpan Kata Sandi'}
          </button>
        </form>
      </div>
    </div>
  );
};

export default ResetPasswordPage;
