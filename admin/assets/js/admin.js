document.addEventListener('submit', function (event) {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const message = form.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const badge = document.getElementById('adminOrderNotificationBadge');
    if (!badge) {
        return;
    }

    const refreshOrderCount = async function () {
        try {
            const response = await fetch(badge.dataset.countUrl, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) {
                throw new Error('Order notification request failed.');
            }

            const data = await response.json();
            if (!Number.isInteger(data.count) || data.count < 0) {
                throw new Error('Order notification response was invalid.');
            }

            badge.textContent = data.count > 0 ? String(data.count) : '';
            badge.hidden = data.count === 0;
            badge.setAttribute(
                'aria-label',
                data.count + ' orders awaiting action'
            );
        } catch (error) {
            console.error('Unable to refresh admin order notifications.', error);
        }
    };

    refreshOrderCount();
    window.setInterval(refreshOrderCount, 30000);
});