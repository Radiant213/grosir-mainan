import React, { useState, useEffect, useCallback } from 'react';
import { useNavigate, Link } from 'react-router-dom';
import {
  ArrowLeft,
  ShieldCheck,
  MapPin,
  Truck,
  FileText,
  Receipt,
  Check,
  Search,
  MessageCircle,
  AlertTriangle,
} from 'lucide-react';
import { useCart } from '@shared/context/CartContext';
import { useAuth } from '@shared/context/AuthContext';
import { formatCurrency } from '@shared/utils/formatCurrency';
import { getEffectiveUnitPriceForQty } from '@shared/utils/wholesalePrice';
import ordersApi from '@shared/api/orders';
import addressesApi from '@shared/api/addresses';
import settingsApi from '@shared/api/settings';
import shippingApi from '@shared/api/shipping';
import { payWithSnap } from '@shared/utils/midtransSnap';
import { useToast } from '../components/Toast';

const CheckoutPage = () => {
  const navigate = useNavigate();
  const { items, total, totalItems, clearCart } = useCart();
  const { user, isAuthenticated } = useAuth();
  const { addToast } = useToast();

  const [savedAddresses, setSavedAddresses] = useState([]);
  const [selectedAddressId, setSelectedAddressId] = useState(null);
  const [isManualAddress, setIsManualAddress] = useState(false);

  const [formData, setFormData] = useState({
    shipping_name: user?.name || '',
    shipping_phone: user?.phone || '',
    shipping_address: user?.address || '',
    shipping_city: '',
    shipping_postal_code: '',
    shipping_area_id: '',
    notes: '',
  });

  // Area search autocomplete
  const [areaQuery, setAreaQuery] = useState('');
  const [areaResults, setAreaResults] = useState([]);
  const [isSearchingArea, setIsSearchingArea] = useState(false);

  // Settings & shipping rates
  const [publicSettings, setPublicSettings] = useState({
    enable_cargo_quote: true,
    cargo_quote_threshold_kg: 30,
    enable_whatsapp_checkout: true,
    whatsapp_admin_number: '',
  });
  const [shippingMode, setShippingMode] = useState('auto_courier');
  const [ratesResult, setRatesResult] = useState(null);
  const [selectedRate, setSelectedRate] = useState(null);
  const [isLoadingRates, setIsLoadingRates] = useState(false);

  const [isProcessing, setIsProcessing] = useState(false);
  const [errorMessage, setErrorMessage] = useState('');

  // Load settings
  useEffect(() => {
    settingsApi
      .getPublicSettings()
      .then((s) => {
        if (s) setPublicSettings((prev) => ({ ...prev, ...s }));
      })
      .catch(() => {});
  }, []);

  // Load saved addresses
  useEffect(() => {
    if (!isAuthenticated) return;
    addressesApi
      .getAddresses()
      .then((addrs) => {
        const list = addrs || [];
        setSavedAddresses(list);
        if (list.length > 0) {
          const primary = list.find((a) => a.is_primary) || list[0];
          setSelectedAddressId(primary.id);
          setFormData({
            shipping_name: primary.recipient_name,
            shipping_phone: primary.phone,
            shipping_address: primary.address_line,
            shipping_city: primary.city,
            shipping_postal_code: primary.postal_code || '',
            shipping_area_id: primary.area_id || '',
            notes: primary.notes || '',
          });
          setAreaQuery(primary.city || primary.postal_code || '');
        }
      })
      .catch(() => {});
  }, [isAuthenticated]);

  // Area search debounce
  useEffect(() => {
    if (!areaQuery || areaQuery.trim().length < 2) {
      setAreaResults([]);
      return;
    }

    const timer = setTimeout(async () => {
      setIsSearchingArea(true);
      try {
        const res = await shippingApi.searchAreas(areaQuery.trim());
        setAreaResults(res.data || []);
      } catch {
        setAreaResults([]);
      } finally {
        setIsSearchingArea(false);
      }
    }, 300);

    return () => clearTimeout(timer);
  }, [areaQuery]);

  // Fetch shipping rates whenever destination or cart items change
  const fetchShippingRates = useCallback(async () => {
    if (items.length === 0) return;
    const postal = formData.shipping_postal_code?.trim();
    const areaId = formData.shipping_area_id?.trim();
    if (!postal && !areaId) return;

    setIsLoadingRates(true);
    try {
      const res = await shippingApi.getRates({
        destination_postal_code: postal || undefined,
        destination_area_id: areaId || undefined,
        items: items.map((item) => ({
          product_id: item.product_id,
          quantity: item.quantity,
        })),
      });
      setRatesResult(res);
      if (Array.isArray(res.rates) && res.rates.length > 0) {
        setSelectedRate((prev) => {
          if (prev) {
            const match = res.rates.find((r) => r.courier_code === prev.courier_code);
            if (match) return match;
          }
          // Default to cargo if heavy, else cheapest rate
          if (res.suggest_cargo_quote) {
            return res.rates.find((r) => r.category === 'cargo') || res.rates[0];
          }
          return res.rates[0];
        });
      }
    } catch (err) {
      console.error('Failed to fetch shipping rates:', err);
    } finally {
      setIsLoadingRates(false);
    }
  }, [items, formData.shipping_postal_code, formData.shipping_area_id]);

  useEffect(() => {
    fetchShippingRates();
  }, [fetchShippingRates]);

  const handleSelectAddress = (addr) => {
    setSelectedAddressId(addr.id);
    setIsManualAddress(false);
    setFormData({
      shipping_name: addr.recipient_name,
      shipping_phone: addr.phone,
      shipping_address: addr.address_line,
      shipping_city: addr.city,
      shipping_postal_code: addr.postal_code || '',
      shipping_area_id: addr.area_id || '',
      notes: addr.notes || '',
    });
    setAreaQuery(addr.city || addr.postal_code || '');
  };

  const handleSelectArea = (area) => {
    setFormData((prev) => ({
      ...prev,
      shipping_city: area.city || area.name,
      shipping_postal_code: area.postal_code || '',
      shipping_area_id: area.area_id || '',
    }));
    setAreaQuery(area.name);
    setAreaResults([]);
  };

  if (!isAuthenticated) {
    return (
      <div className="max-w-md mx-auto px-4 py-20 text-center space-y-3">
        <h2 className="text-xl font-bold text-deep-navy">Silakan Masuk Terlebih Dahulu</h2>
        <p className="text-sm text-on-surface-variant">
          Anda perlu login ke akun toko untuk melanjutkan checkout grosir.
        </p>
        <Link
          to="/login?redirect=/checkout"
          className="inline-block px-6 py-3 rounded-lg bg-cobalt-blue text-white text-sm font-semibold"
        >
          Masuk ke Akun
        </Link>
      </div>
    );
  }

  if (items.length === 0) {
    return (
      <div className="max-w-md mx-auto px-4 py-20 text-center space-y-3">
        <h2 className="text-xl font-bold text-deep-navy">Keranjang Grosir Kosong</h2>
        <p className="text-sm text-on-surface-variant">
          Tambahkan produk mainan terlebih dahulu sebelum membuat pesanan.
        </p>
        <Link
          to="/products?view=table"
          className="inline-block px-6 py-3 rounded-lg bg-cobalt-blue text-white text-sm font-semibold"
        >
          Buka Mode Order Cepat
        </Link>
      </div>
    );
  }

  const isManualQuote = shippingMode === 'manual_cargo_quote';
  const enableCargoQuote = Boolean(publicSettings.enable_cargo_quote ?? true);
  const suggestCargoQuote = Boolean(ratesResult?.suggest_cargo_quote);
  const thresholdKg = Number(ratesResult?.cargo_quote_threshold_kg ?? publicSettings.cargo_quote_threshold_kg ?? 30);
  const weights = ratesResult?.weights;

  const shippingCost = isManualQuote ? 0 : Number(selectedRate?.cost ?? 0);
  const grandTotal = total + shippingCost;

  const handleCheckoutSubmit = async (e) => {
    e.preventDefault();
    setErrorMessage('');

    if (!formData.shipping_name || !formData.shipping_phone || !formData.shipping_address) {
      setErrorMessage('Mohon lengkapi nama penerima, nomor WhatsApp, dan alamat pengiriman.');
      return;
    }

    if (!isManualQuote && !selectedRate) {
      setErrorMessage('Pilih salah satu ekspedisi/kargo atau gunakan opsi Konfirmasi Ongkir Kargo Manual.');
      return;
    }

    setIsProcessing(true);
    try {
      const result = await ordersApi.createOrder({
        shipping_name: formData.shipping_name,
        shipping_phone: formData.shipping_phone,
        shipping_address: formData.shipping_address,
        shipping_city: formData.shipping_city || null,
        shipping_postal_code: formData.shipping_postal_code || null,
        shipping_cost: shippingCost,
        shipping_mode: shippingMode,
        courier_name: isManualQuote ? null : selectedRate?.courier_name || null,
        notes: formData.notes || null,
      });

      const { snap_token, order } = result;

      if (isManualQuote || !snap_token) {
        await clearCart();
        addToast({
          title: 'Permintaan Ongkir Kargo Terkirim',
          message: `Pesanan ${order.invoice_number || order.order_number} menunggu konfirmasi ongkir admin. Invoice PDF sudah dapat diunduh.`,
          type: 'success',
        });
        navigate('/dashboard?tab=orders');
        return;
      }

      await payWithSnap(snap_token, {
        onSuccess: () => {
          clearCart();
          addToast({
            title: 'Pembayaran Berhasil',
            message: `Pesanan #${order.order_number} lunas dan siap diproses.`,
            type: 'success',
          });
          navigate('/dashboard?tab=orders');
        },
        onPending: () => {
          clearCart();
          navigate('/dashboard?tab=orders');
        },
        onError: () => {
          addToast({
            title: 'Pembayaran Belum Selesai',
            message: 'Anda dapat melanjutkan pembayaran dari Riwayat Pesanan.',
            type: 'error',
          });
          navigate('/dashboard?tab=orders');
        },
        onClose: () => {
          navigate('/dashboard?tab=orders');
        },
      });
    } catch (err) {
      setErrorMessage(err.message || 'Gagal memproses pesanan.');
    } finally {
      setIsProcessing(false);
    }
  };

  const handleWhatsAppCheckout = () => {
    const waNumber = String(publicSettings.whatsapp_admin_number || '').replace(/\D/g, '');
    if (!waNumber) return;

    const lines = items.map(
      (item, i) =>
        `${i + 1}. ${item.product?.name} (${item.quantity} pcs) - ${formatCurrency(
          Number(item.subtotal ?? getEffectiveUnitPriceForQty(item.product, item.quantity, item.variant) * item.quantity)
        )}`
    );
    const msg = [
      'Halo Admin, saya ingin memesan grosir mainan:',
      ...lines,
      `Subtotal: ${formatCurrency(total)}`,
      `Tujuan: ${formData.shipping_name}, ${formData.shipping_city} ${formData.shipping_postal_code}`,
      `Mode Kirim: ${isManualQuote ? 'Konfirmasi Ongkir Kargo Manual' : selectedRate?.courier_name || '-'}`,
    ].join('\n');

    window.open(`https://wa.me/${waNumber}?text=${encodeURIComponent(msg)}`, '_blank', 'noopener,noreferrer');
  };

  const canWhatsapp =
    Boolean(publicSettings.enable_whatsapp_checkout) &&
    Boolean(publicSettings.whatsapp_admin_number);

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8 pb-16 text-left animate-fade-in">
      <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
          <Link
            to="/products?view=table"
            className="inline-flex items-center gap-1.5 text-sm font-semibold text-on-surface-variant hover:text-cobalt-blue mb-1"
          >
            <ArrowLeft size={15} />
            <span>Kembali ke Katalog</span>
          </Link>
          <h1 className="text-[28px] font-bold text-deep-navy tracking-tight">
            Checkout Pesanan Grosir
          </h1>
        </div>
        <div className="inline-flex items-center gap-2 text-xs font-semibold text-on-surface-variant">
          <ShieldCheck size={16} className="text-sni-success" />
          <span>Invoice Resmi PDF Otomatis</span>
        </div>
      </div>

      {errorMessage && (
        <div className="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
          {errorMessage}
        </div>
      )}

      <form onSubmit={handleCheckoutSubmit} className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {/* Left Column */}
        <div className="lg:col-span-7 space-y-6">
          {/* Address Card */}
          <section className="bg-white border border-outline-variant rounded-xl p-6 shadow-xs space-y-4">
            <div className="flex items-center justify-between pb-3 border-b border-outline-variant">
              <h2 className="text-lg font-bold text-deep-navy flex items-center gap-2">
                <MapPin size={18} className="text-cobalt-blue" />
                <span>Alamat Pengiriman &amp; Data Toko</span>
              </h2>
              <Link
                to="/dashboard?tab=addresses"
                className="text-xs font-semibold text-cobalt-blue hover:underline"
              >
                Kelola Alamat
              </Link>
            </div>

            {savedAddresses.length > 0 && (
              <div className="space-y-2.5">
                {savedAddresses.map((addr) => {
                  const selected = selectedAddressId === addr.id && !isManualAddress;
                  return (
                    <div
                      key={addr.id}
                      onClick={() => handleSelectAddress(addr)}
                      className={`p-3.5 rounded-lg border-2 cursor-pointer transition-colors ${
                        selected
                          ? 'border-cobalt-blue bg-cobalt-soft/50'
                          : 'border-outline-variant hover:border-cobalt-blue/50'
                      }`}
                    >
                      <div className="flex items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                          <span className="px-2 py-0.5 rounded-md bg-surface-container text-xs font-semibold text-deep-navy">
                            {addr.label}
                          </span>
                          {addr.is_primary && (
                            <span className="px-2 py-0.5 rounded-md bg-sni-surface text-sni-text text-[11px] font-bold">
                              Utama
                            </span>
                          )}
                        </div>
                        <span
                          className={`w-5 h-5 rounded-full border flex items-center justify-center ${
                            selected ? 'bg-cobalt-blue border-cobalt-blue text-white' : 'border-outline'
                          }`}
                        >
                          {selected && <Check size={12} strokeWidth={3} />}
                        </span>
                      </div>
                      <p className="text-sm font-semibold text-deep-navy mt-1.5">
                        {addr.recipient_name} • <span className="tabular-nums font-normal text-on-surface-variant">{addr.phone}</span>
                      </p>
                      <p className="text-xs text-on-surface-variant mt-0.5">
                        {addr.address_line}, {addr.city} {addr.postal_code}
                      </p>
                    </div>
                  );
                })}
                <button
                  type="button"
                  onClick={() => setIsManualAddress(true)}
                  className={`w-full py-2 rounded-lg border text-xs font-semibold transition-colors ${
                    isManualAddress
                      ? 'border-cobalt-blue bg-cobalt-soft text-cobalt-dark'
                      : 'border-dashed border-outline text-on-surface-variant hover:border-cobalt-blue'
                  }`}
                >
                  + Gunakan Alamat Baru / Manual
                </button>
              </div>
            )}

            {(isManualAddress || savedAddresses.length === 0) && (
              <div className="space-y-4 pt-2 border-t border-outline-variant">
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <label className="space-y-1 block">
                    <span className="text-xs font-semibold text-deep-navy">Nama Toko / Penerima</span>
                    <input
                      type="text"
                      required
                      value={formData.shipping_name}
                      onChange={(e) => setFormData({ ...formData, shipping_name: e.target.value })}
                      className="w-full px-3.5 py-2.5 rounded-lg border border-outline-variant text-sm focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft focus:outline-none"
                    />
                  </label>
                  <label className="space-y-1 block">
                    <span className="text-xs font-semibold text-deep-navy">No. WhatsApp Aktif</span>
                    <input
                      type="tel"
                      required
                      value={formData.shipping_phone}
                      onChange={(e) => setFormData({ ...formData, shipping_phone: e.target.value })}
                      className="w-full px-3.5 py-2.5 rounded-lg border border-outline-variant text-sm tabular-nums focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft focus:outline-none"
                    />
                  </label>
                </div>

                {/* Area / Postal Search Autocomplete */}
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div className="relative space-y-1">
                    <span className="text-xs font-semibold text-deep-navy block">Cari Kota / Kecamatan Tujuan</span>
                    <div className="relative flex items-center">
                      <Search size={14} className="absolute left-3 text-outline" />
                      <input
                        type="text"
                        value={areaQuery}
                        onChange={(e) => setAreaQuery(e.target.value)}
                        placeholder="Ketik mis. Surabaya / Bandung / 11220"
                        className="w-full pl-9 pr-3 py-2.5 rounded-lg border border-outline-variant text-sm focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft focus:outline-none"
                      />
                    </div>
                    {isSearchingArea && (
                      <p className="text-[11px] text-outline">Mencari area...</p>
                    )}
                    {areaResults.length > 0 && (
                      <div className="absolute top-full inset-x-0 mt-1 bg-white border border-outline-variant rounded-lg shadow-lg max-h-48 overflow-y-auto z-30 divide-y divide-outline-variant">
                        {areaResults.map((a, idx) => (
                          <button
                            key={a.area_id || idx}
                            type="button"
                            onClick={() => handleSelectArea(a)}
                            className="w-full text-left px-3 py-2 text-xs hover:bg-cobalt-soft flex items-center justify-between gap-2"
                          >
                            <span className="font-medium text-deep-navy">{a.name}</span>
                            <span className="font-mono text-outline shrink-0">{a.postal_code}</span>
                          </button>
                        ))}
                      </div>
                    )}
                  </div>

                  <label className="space-y-1 block">
                    <span className="text-xs font-semibold text-deep-navy">Kode Pos</span>
                    <input
                      type="text"
                      required
                      value={formData.shipping_postal_code}
                      onChange={(e) => setFormData({ ...formData, shipping_postal_code: e.target.value })}
                      placeholder="Contoh: 60119"
                      className="w-full px-3.5 py-2.5 rounded-lg border border-outline-variant text-sm tabular-nums focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft focus:outline-none"
                    />
                  </label>
                </div>

                <label className="space-y-1 block">
                  <span className="text-xs font-semibold text-deep-navy">Alamat Lengkap Toko / Gudang</span>
                  <textarea
                    rows={2}
                    required
                    value={formData.shipping_address}
                    onChange={(e) => setFormData({ ...formData, shipping_address: e.target.value })}
                    placeholder="Jalan, nomor, RT/RW, patokan gudang..."
                    className="w-full px-3.5 py-2.5 rounded-lg border border-outline-variant text-sm focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft focus:outline-none"
                  />
                </label>

                <label className="space-y-1 block">
                  <span className="text-xs font-semibold text-deep-navy">Catatan Pesanan (Opsional)</span>
                  <input
                    type="text"
                    value={formData.notes}
                    onChange={(e) => setFormData({ ...formData, notes: e.target.value })}
                    placeholder="Contoh: Mohon packing kardus tebal / pisah warna"
                    className="w-full px-3.5 py-2.5 rounded-lg border border-outline-variant text-sm focus:border-cobalt-blue focus:ring-2 focus:ring-cobalt-soft focus:outline-none"
                  />
                </label>
              </div>
            )}
          </section>

          {/* Shipping Method Card */}
          <section className="bg-white border border-outline-variant rounded-xl p-6 shadow-xs space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-outline-variant">
              <h2 className="text-lg font-bold text-deep-navy flex items-center gap-2">
                <Truck size={18} className="text-cobalt-blue" />
                <span>Metode Pengiriman</span>
              </h2>
              {weights && (
                <span className="text-xs font-semibold px-2.5 py-1 rounded-md bg-surface-container text-deep-navy tabular-nums">
                  Berat Tagih: {Number(weights.chargeable_weight_kg || 0).toFixed(2)} kg
                </span>
              )}
            </div>

            {suggestCargoQuote && enableCargoQuote && (
              <div className="p-3 rounded-lg bg-amber-surface border border-amber-300 text-amber-text text-xs flex items-start gap-2">
                <AlertTriangle size={15} className="shrink-0 mt-0.5" />
                <span className="tabular-nums">
                  Berat tagih pesanan mencapai <strong>{weights?.chargeable_weight_kg} kg</strong> (≥ {thresholdKg} kg).
                  Kami merekomendasikan opsi <strong>Konfirmasi Ongkir Kargo Manual</strong> untuk tarif truk/kapal yang lebih hemat.
                </span>
              </div>
            )}

            <div className="space-y-3">
              {/* Option 1: Auto Courier / Cargo */}
              <div
                className={`p-4 rounded-xl border-2 transition-colors ${
                  shippingMode === 'auto_courier'
                    ? 'border-cobalt-blue bg-cobalt-soft/60'
                    : 'border-outline-variant bg-white hover:border-cobalt-blue/40'
                }`}
              >
                <label className="flex items-start gap-3 cursor-pointer">
                  <input
                    type="radio"
                    name="shipping_mode"
                    checked={shippingMode === 'auto_courier'}
                    onChange={() => setShippingMode('auto_courier')}
                    className="mt-1 text-cobalt-blue focus:ring-cobalt-blue"
                  />
                  <div className="flex-1">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <span className="text-sm font-bold text-deep-navy">
                        Estimasi Ekspedisi &amp; Kargo Otomatis
                      </span>
                      <span className="px-2 py-0.5 rounded-md bg-cobalt-blue text-white text-[11px] font-semibold">
                        Instan
                      </span>
                    </div>
                    <p className="text-xs text-on-surface-variant mt-0.5 tabular-nums">
                      {weights
                        ? `Aktual ${Number(weights.actual_weight_gram / 1000).toFixed(2)} kg • Volumetrik ${Number(weights.volumetric_weight_gram / 1000).toFixed(2)} kg → Tagih ${Number(weights.chargeable_weight_kg).toFixed(2)} kg`
                        : 'Pilih kota/kode pos tujuan untuk menghitung estimasi ongkir.'}
                    </p>
                  </div>
                </label>

                {shippingMode === 'auto_courier' && (
                  <div className="pl-7 pt-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5 tabular-nums">
                    {isLoadingRates ? (
                      <p className="text-xs text-outline col-span-2">Menghitung tarif ekspedisi...</p>
                    ) : !ratesResult?.rates?.length ? (
                      <p className="text-xs text-outline col-span-2">
                        Masukkan kode pos tujuan untuk menampilkan pilihan kurir.
                      </p>
                    ) : (
                      ratesResult.rates.map((rate) => {
                        const active = selectedRate?.courier_code === rate.courier_code;
                        return (
                          <button
                            key={rate.courier_code}
                            type="button"
                            onClick={() => setSelectedRate(rate)}
                            className={`p-3 rounded-lg border text-left flex items-center justify-between gap-2 bg-white transition-colors ${
                              active
                                ? 'border-cobalt-blue ring-1 ring-cobalt-blue'
                                : 'border-outline-variant hover:border-cobalt-blue/50'
                            }`}
                          >
                            <div>
                              <p className="text-xs font-bold text-deep-navy flex items-center gap-1.5">
                                <span>{rate.courier_name}</span>
                                {rate.category === 'cargo' && (
                                  <span className="px-1.5 py-0.5 rounded bg-amber-surface text-amber-text text-[10px]">
                                    Kargo
                                  </span>
                                )}
                              </p>
                              <p className="text-[11px] text-on-surface-variant">
                                {rate.etd} • {rate.billed_weight_kg} kg
                              </p>
                            </div>
                            <span className="text-sm font-bold text-cobalt-blue shrink-0">
                              {formatCurrency(rate.cost)}
                            </span>
                          </button>
                        );
                      })
                    )}
                  </div>
                )}
              </div>

              {/* Option 2: Manual Cargo Quote */}
              {enableCargoQuote && (
                <label
                  className={`block p-4 rounded-xl border-2 cursor-pointer transition-colors ${
                    shippingMode === 'manual_cargo_quote'
                      ? 'border-cobalt-blue bg-cobalt-soft/60'
                      : 'border-outline-variant bg-white hover:border-cobalt-blue/40'
                  }`}
                >
                  <div className="flex items-start gap-3">
                    <input
                      type="radio"
                      name="shipping_mode"
                      checked={shippingMode === 'manual_cargo_quote'}
                      onChange={() => setShippingMode('manual_cargo_quote')}
                      className="mt-1 text-cobalt-blue focus:ring-cobalt-blue"
                    />
                    <div className="flex-1">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="text-sm font-bold text-deep-navy">
                          Minta Konfirmasi Ongkir Kargo Manual
                        </span>
                        <span className="px-2 py-0.5 rounded-md bg-amber-surface text-amber-text text-[11px] font-bold">
                          {suggestCargoQuote ? 'Direkomendasikan' : 'Hemat Partai'}
                        </span>
                      </div>
                      <p className="text-xs text-on-surface-variant mt-0.5">
                        Pesanan masuk sebagai <strong>Menunggu Konfirmasi Ongkir Kargo</strong>. Admin akan mencarikan tarif ekspedisi kargo termurah dan mengirim invoice final sebelum pembayaran.
                      </p>
                    </div>
                  </div>
                </label>
              )}
            </div>
          </section>
        </div>

        {/* Right Column: Sticky Summary */}
        <aside className="lg:col-span-5 bg-white border border-outline-variant rounded-xl p-6 shadow-xs space-y-4 sticky top-24 tabular-nums">
          <div className="flex items-center justify-between pb-3 border-b border-outline-variant">
            <h2 className="text-lg font-bold text-deep-navy">Ringkasan Pembayaran</h2>
            <span className="text-xs font-semibold text-cobalt-blue">
              {totalItems} pcs • {items.length} SKU
            </span>
          </div>

          <div className="space-y-2 max-h-56 overflow-y-auto pr-1 text-xs">
            {items.map((item) => {
              const unit = Number(
                item.unit_price ??
                  getEffectiveUnitPriceForQty(item.product, item.quantity, item.variant)
              );
              return (
                <div key={item.id} className="flex items-start justify-between gap-3">
                  <div className="min-w-0">
                    <p className="font-semibold text-deep-navy truncate">
                      {item.product?.name}
                    </p>
                    <p className="text-on-surface-variant">
                      {item.quantity} × {formatCurrency(unit)}
                    </p>
                  </div>
                  <span className="font-semibold text-deep-navy shrink-0">
                    {formatCurrency(item.subtotal ?? unit * item.quantity)}
                  </span>
                </div>
              );
            })}
          </div>

          <div className="pt-3 border-t border-outline-variant space-y-1.5 text-sm">
            <div className="flex justify-between">
              <span className="text-on-surface-variant">Subtotal Produk Grosir</span>
              <span className="font-semibold text-deep-navy">{formatCurrency(total)}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-on-surface-variant">
                Ongkos Kirim ({isManualQuote ? 'Konfirmasi Kargo' : selectedRate?.courier_name || '-'})
              </span>
              <span className="font-semibold text-deep-navy">
                {isManualQuote ? 'Menunggu Admin' : formatCurrency(shippingCost)}
              </span>
            </div>
          </div>

          <div className="pt-3 border-t border-outline-variant flex items-baseline justify-between">
            <span className="text-base font-semibold text-deep-navy">Total Tagihan</span>
            <span className="text-2xl font-bold text-cobalt-blue">
              {isManualQuote ? `${formatCurrency(total)} + Ongkir` : formatCurrency(grandTotal)}
            </span>
          </div>

          <button
            type="submit"
            disabled={isProcessing}
            className="w-full py-3.5 px-5 rounded-lg bg-wholesale-tertiary hover:bg-wholesale-orange disabled:bg-surface-high disabled:text-outline text-white text-sm font-semibold flex items-center justify-center gap-2 transition-colors shadow-sm"
          >
            <Receipt size={17} />
            <span>
              {isProcessing
                ? 'Memproses...'
                : isManualQuote
                  ? 'Ajukan Pesanan & Minta Ongkir Kargo'
                  : 'Buat Pesanan & Terbitkan Invoice'}
            </span>
          </button>

          {canWhatsapp && (
            <button
              type="button"
              onClick={handleWhatsAppCheckout}
              className="w-full py-2.5 px-4 rounded-lg border border-sni-success/40 bg-sni-surface/60 hover:bg-sni-surface text-sni-text text-sm font-semibold flex items-center justify-center gap-2 transition-colors"
            >
              <MessageCircle size={16} />
              <span>Order / Konsultasi via WhatsApp</span>
            </button>
          )}

          <div className="p-3 rounded-lg bg-cobalt-soft border border-outline-variant flex items-start gap-2.5">
            <FileText size={16} className="text-cobalt-blue shrink-0 mt-0.5" />
            <p className="text-xs text-cobalt-dark leading-relaxed">
              <strong>Invoice Resmi PDF</strong> (mencantumkan SKU, harga satuan tier, berat volumetrik, dan status bayar) otomatis tersedia di Riwayat Pesanan.
            </p>
          </div>
        </aside>
      </form>
    </div>
  );
};

export default CheckoutPage;
