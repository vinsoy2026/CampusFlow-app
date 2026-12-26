// Only refresh the changing part of the page. PHP still handles each form.
const view = document.querySelector('#live');
const notice = document.querySelector('#connection');
let lastSignal = '';
let busy = false;
let leaving = false;

function updateAlerts() {
    const button = document.querySelector('#alerts');
    if (!button) { lastSignal = ''; return; }
    const allowed = 'Notification' in window && Notification.permission === 'granted';
    const unavailable = !('Notification' in window) || !window.isSecureContext ||
        Notification.permission === 'denied';
    button.disabled = allowed || unavailable;
    button.textContent = allowed ? 'Desktop alerts on' :
        unavailable ? 'On-screen alerts only' : 'Enable desktop alerts';
    const signal = view.querySelector('[data-signal]')?.dataset.signal || '';
    if (allowed && signal && signal !== lastSignal) {
        try {
            new Notification('CampusFlow', { body: signal, tag: 'campusflow' });
        } catch {
            button.textContent = 'On-screen alerts only';
        }
    }
    lastSignal = signal;
}

async function refresh() {
    if (busy || leaving) return;
    busy = true;
    try {
        const url = new URL(location.href);
        url.searchParams.set('partial', '1');
        const response = await fetch(url, { cache: 'no-store' });
        if (response.status === 401) { location.reload(); return; }
        if (!response.ok) throw Error();
        const html = new DOMParser().parseFromString(await response.text(), 'text/html');
        const fresh = html.querySelector('#live');
        if (!fresh) throw Error();
        if (!leaving && fresh.innerHTML !== view.dataset.previous) {
            view.dataset.previous = fresh.innerHTML;
            view.innerHTML = fresh.innerHTML;
        }
        updateAlerts();
        notice.textContent = '';
    } catch {
        notice.textContent = 'Updates interrupted. Check the server. Retrying…';
    } finally { busy = false; }
}

if (view) {
    view.dataset.previous = view.innerHTML;
    updateAlerts();
    document.addEventListener('click', async event => {
        if (event.target.id !== 'alerts') return;
        try {
            await Notification.requestPermission();
            lastSignal = '';
            updateAlerts();
        } catch { event.target.textContent = 'On-screen alerts only'; }
    });
    document.addEventListener('submit', event => {
        if (event.target.elements.action?.value === 'cancel' && !confirm('Leave this queue?')) {
            event.preventDefault(); return;
        }
        leaving = true;
    });
    window.addEventListener('pageshow', () => { leaving = false; });
    setInterval(refresh, 3000);
}
