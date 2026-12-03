document.addEventListener('DOMContentLoaded', () => {
    const tabs = document.querySelectorAll('[data-auth-tab]');
    const panels = document.querySelectorAll('[data-auth-panel]');
    const rfidInput = document.getElementById('rfid_uid');
    const rfidForm = document.getElementById('rfid-form');
    let submitTimer;

    const activateTab = (method, focusRfid = false) => {
        tabs.forEach((tab) => {
            const isActive = tab.dataset.authTab === method;
            tab.classList.toggle('is-active', isActive);
            tab.setAttribute('aria-selected', String(isActive));
        });

        panels.forEach((panel) => {
            panel.hidden = panel.dataset.authPanel !== method;
        });

        if (focusRfid && method === 'rfid') {
            window.setTimeout(() => rfidInput?.focus(), 0);
        }
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => activateTab(tab.dataset.authTab, true));
    });

    rfidInput?.addEventListener('input', () => {
        window.clearTimeout(submitTimer);
        if (rfidInput.value.trim().length >= 8) {
            submitTimer = window.setTimeout(() => rfidForm?.requestSubmit(), 600);
        }
    });

    const activeMethod = document.querySelector('[data-auth-tab].is-active')?.dataset.authTab || 'token';
    activateTab(activeMethod, activeMethod === 'rfid');
});
