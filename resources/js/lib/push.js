// Web Push helpers for the admin app. iPhone only allows push for an app
// added to the home screen (iOS 16.4+), so we detect that case.

export const supported = () => typeof window !== 'undefined' && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

export const isIos = () => /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

export const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

export async function registration() {
    return navigator.serviceWorker.register('/sw.js', { scope: '/' });
}

export async function currentSubscription() {
    if (!supported()) return null;
    const reg = await navigator.serviceWorker.getRegistration('/');
    return reg ? reg.pushManager.getSubscription() : null;
}

function urlBase64ToUint8Array(base64) {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

function csrf() {
    return decodeURIComponent(document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))?.split('=')[1] ?? '');
}

async function send(method, body) {
    const res = await fetch('/admin/push-subscriptions', {
        method,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
    if (!res.ok) throw new Error(`Серверот одговори ${res.status}`);
}

/** Ask for permission, subscribe this device and save it on the server. */
export async function subscribe(vapidKey) {
    const permission = await Notification.requestPermission();
    if (permission !== 'granted') throw new Error('Известувањата се одбиени во поставките на прелистувачот.');

    const reg = await registration();
    await navigator.serviceWorker.ready;
    let sub = await reg.pushManager.getSubscription();
    if (!sub) {
        sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(vapidKey) });
    }
    const json = sub.toJSON();
    const encoding = (PushManager.supportedContentEncodings || ['aes128gcm']).includes('aes128gcm') ? 'aes128gcm' : 'aesgcm';
    await send('POST', { endpoint: json.endpoint, keys: json.keys, contentEncoding: encoding });
    return sub;
}

export async function unsubscribe() {
    const sub = await currentSubscription();
    if (!sub) return;
    await send('DELETE', { endpoint: sub.endpoint });
    await sub.unsubscribe();
}
