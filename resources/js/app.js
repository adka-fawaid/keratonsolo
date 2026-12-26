const submitFilter = (form) => {
    const from = form.querySelector('[name="from"]')?.value;
    const to = form.querySelector('[name="to"]')?.value;

    if (from && to && from > to) return;
    form.requestSubmit();
};

const bindAutoFilters = (root = document) => {
    root.querySelectorAll('[data-auto-filter]').forEach((form) => {
        let timer;

        form.querySelectorAll('input[type="date"], select').forEach((field) => {
            field.addEventListener('change', () => submitFilter(form));
        });
        form.querySelectorAll('[data-search-input]').forEach((field) => {
            field.addEventListener('input', () => {
                window.clearTimeout(timer);
                timer = window.setTimeout(() => submitFilter(form), 350);
            });
        });
    });
};

const bindExportDialogs = () => {
    document.querySelectorAll('[data-export-dialog]').forEach((dialog) => {
        const open = document.querySelector('[data-open-export]');
        const close = dialog.querySelector('[data-close-export]');

        open?.addEventListener('click', () => dialog.showModal());
        close?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    });
};

const bindMethodDialog = () => {
    const dialog = document.querySelector('[data-method-dialog]');
    if (!dialog) return;

    const methodInput = dialog.querySelector('[data-confirm-method-input]');
    const methodLabel = dialog.querySelector('[data-confirm-method-label]');
    const close = dialog.querySelector('[data-close-method-dialog]');

    document.querySelectorAll('[data-open-method-confirm]').forEach((button) => {
        button.addEventListener('click', () => {
            methodInput.value = button.dataset.method;
            methodLabel.textContent = button.dataset.methodLabel;
            dialog.showModal();
        });
    });
    close?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
};

const bindLiveDashboard = () => {
    const initial = document.querySelector('#dashboard-live');
    if (!initial) return;

    let isRefreshing = false;
    window.setInterval(async () => {
        const current = document.querySelector('#dashboard-live');
        if (!current || isRefreshing || document.hidden) return;

        isRefreshing = true;
        try {
            const response = await fetch(current.dataset.refreshUrl, {
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store',
            });
            if (!response.ok) return;

            const template = document.createElement('template');
            template.innerHTML = (await response.text()).trim();
            const refreshed = template.content.querySelector('#dashboard-live');
            if (refreshed) {
                current.replaceWith(refreshed);
                bindAutoFilters(refreshed);
            }
        } catch {
            // The current dashboard remains usable during a temporary connection issue.
        } finally {
            isRefreshing = false;
        }
    }, 15000);
};

document.addEventListener('DOMContentLoaded', () => {
    bindAutoFilters();
    bindExportDialogs();
    bindMethodDialog();
    bindLiveDashboard();
});
