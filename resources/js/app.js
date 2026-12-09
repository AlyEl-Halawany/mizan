import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const body = document.body;
const merchantId = body.dataset.merchantId;
const page = body.dataset.page;
const dot = document.getElementById('live-dot');

function badge(tone, label) {
    const span = document.createElement('span');
    span.className = `badge ${tone}`;
    span.textContent = label;
    return span;
}

function money(piastres) {
    return (piastres / 100).toLocaleString('en-EG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

if (merchantId && (page === 'shipment' || page === 'reconciliation')) {
    const echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
        wssPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME || 'http') === 'https',
        enabledTransports: ['ws', 'wss'],
    });

    echo.connector.pusher.connection.bind('connected', () => dot?.classList.add('on'));
    echo.connector.pusher.connection.bind('disconnected', () => dot?.classList.remove('on'));
    echo.connector.pusher.connection.bind('unavailable', () => dot?.classList.remove('on'));

    if (page === 'shipment') {
        const reference = body.dataset.shipmentReference;
        const timeline = document.getElementById('timeline');
        const statusSlot = document.getElementById('shipment-status');

        echo.private(`merchants.${merchantId}.shipments`).listen('.shipment.status', (event) => {
            if (event.reference !== reference || !timeline) {
                return;
            }

            const item = document.createElement('li');
            item.className = 'is-new';

            const when = document.createElement('span');
            when.className = 'when';
            when.textContent = new Date(event.occurred_at).toLocaleString('en-GB', { hour12: false });

            const change = document.createElement('span');
            if (event.from) {
                const from = document.createElement('span');
                from.className = 'muted';
                from.textContent = `${event.from} → `;
                change.append(from);
            }
            const to = document.createElement('span');
            to.className = 'strong';
            to.textContent = event.label;
            change.append(to);

            if (event.reason) {
                const reason = document.createElement('span');
                reason.className = 'muted small';
                reason.textContent = ` · ${event.reason}`;
                change.append(reason);
            }

            const actor = document.createElement('span');
            actor.className = 'small muted';
            actor.textContent = event.actor;

            item.append(when, change, actor);
            timeline.prepend(item);

            if (statusSlot) {
                statusSlot.replaceChildren(badge(event.tone, event.label));
            }
        });
    }

    if (page === 'reconciliation') {
        const remittanceId = Number(body.dataset.remittanceId);
        const counter = document.getElementById('exception-count');
        let open = counter ? Number.parseInt(counter.textContent, 10) : 0;

        echo.private(`merchants.${merchantId}.reconciliation`).listen('.reconciliation.line', (event) => {
            if (event.remittance_id !== remittanceId) {
                return;
            }

            const row = document.getElementById(`line-${event.line_id}`);
            if (!row) {
                return;
            }

            const cell = row.querySelector('[data-role="match"]');
            if (cell) {
                cell.replaceChildren(badge(event.tone, event.label));
            }

            row.classList.remove('is-new');
            void row.offsetWidth;
            row.classList.add('is-new');

            const exception = ['short', 'over', 'duplicate', 'unmatched'].includes(event.match_status);
            if (exception && counter) {
                open += 1;
                counter.textContent = `${open} open exceptions`;
            }
        });
    }
}
