/**
 * Dynamic loader and trigger for MidTrans Snap JS in Sandbox/Production
 */
const IS_PRODUCTION =
  String(import.meta.env.VITE_MIDTRANS_IS_PRODUCTION).toLowerCase() === 'true';
const MIDTRANS_SNAP_URL = IS_PRODUCTION
  ? 'https://app.midtrans.com/snap/snap.js'
  : 'https://app.sandbox.midtrans.com/snap/snap.js';
const MIDTRANS_CLIENT_KEY = import.meta.env.VITE_MIDTRANS_CLIENT_KEY || '';

let scriptPromise = null;

export const loadMidtransScript = () => {
  if (window.snap) {
    return Promise.resolve(window.snap);
  }

  if (scriptPromise) {
    return scriptPromise;
  }

  scriptPromise = new Promise((resolve, reject) => {
    if (!MIDTRANS_CLIENT_KEY) {
      scriptPromise = null;
      reject(new Error('Konfigurasi VITE_MIDTRANS_CLIENT_KEY belum diatur.'));
      return;
    }

    const existing = document.querySelector('script[data-midtrans-snap="true"]');
    if (existing) {
      existing.addEventListener('load', () => resolve(window.snap), { once: true });
      existing.addEventListener(
        'error',
        () => {
          scriptPromise = null;
          reject(new Error('Gagal memuat script pembayaran MidTrans Snap.'));
        },
        { once: true }
      );
      return;
    }

    const script = document.createElement('script');
    script.src = MIDTRANS_SNAP_URL;
    script.setAttribute('data-client-key', MIDTRANS_CLIENT_KEY);
    script.setAttribute('data-midtrans-snap', 'true');
    script.async = true;

    script.onload = () => {
      resolve(window.snap);
    };

    script.onerror = () => {
      scriptPromise = null;
      script.remove();
      reject(new Error('Gagal memuat script pembayaran MidTrans Snap.'));
    };

    document.body.appendChild(script);
  });

  return scriptPromise;
};

export const payWithSnap = async (snapToken, callbacks = {}) => {
  const snap = await loadMidtransScript();

  if (!snap) {
    throw new Error('MidTrans Snap instance tidak ditemukan.');
  }

  window.snap.pay(snapToken, {
    onSuccess: (result) => {
      if (callbacks.onSuccess) callbacks.onSuccess(result);
    },
    onPending: (result) => {
      if (callbacks.onPending) callbacks.onPending(result);
    },
    onError: (result) => {
      if (callbacks.onError) callbacks.onError(result);
    },
    onClose: () => {
      if (callbacks.onClose) callbacks.onClose();
    },
  });
};

export default { loadMidtransScript, payWithSnap };
