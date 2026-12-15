const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

function urlBase64ToUint8Array(b64) {
  const pad = '='.repeat((4 - (b64.length % 4)) % 4);
  const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

export async function subscribeUserToPush() {
  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
    return { ok: false, reason: 'Browser tidak mendukung notifikasi push.' };
  }

  const permission = await Notification.requestPermission();
  if (permission === 'denied') {
    return { ok: false, reason: 'Izin notifikasi ditolak. Aktifkan melalui pengaturan situs browser.' };
  }
  if (permission !== 'granted') {
    return { ok: false, reason: 'Izin notifikasi belum diberikan.' };
  }

  const key = document.querySelector('meta[name="vapid-public-key"]')?.content;
  if (!key) {
    return { ok: false, reason: 'Konfigurasi Web Push (VAPID) belum tersedia di server.' };
  }

  const reg = await navigator.serviceWorker.register('/sw.js');
  await navigator.serviceWorker.ready;

  const sub = await reg.pushManager.subscribe({
    userVisibleOnly: true,
    applicationServerKey: urlBase64ToUint8Array(key),
  });

  const res = await fetch('/push-subscriptions', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrf(),
      Accept: 'application/json',
    },
    body: JSON.stringify({
      ...sub.toJSON(),
      contentEncoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0],
    }),
  });

  if (!res.ok) {
    return { ok: false, reason: 'Gagal menyimpan langganan push di server.' };
  }

  return { ok: true };
}

export async function unsubscribeFromPush() {
  const reg = await navigator.serviceWorker.getRegistration('/sw.js');
  const sub = await reg?.pushManager.getSubscription();
  if (!sub) return true;

  await fetch('/push-subscriptions', {
    method: 'DELETE',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrf(),
      Accept: 'application/json',
    },
    body: JSON.stringify({ endpoint: sub.endpoint }),
  });
  return sub.unsubscribe();
}

window.subscribeUserToPush = subscribeUserToPush;
window.unsubscribeFromPush = unsubscribeFromPush;