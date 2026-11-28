const settingsDialogs = document.querySelectorAll('[data-settings-modal]');

settingsDialogs.forEach((dialog) => {
    dialog.querySelectorAll('[data-settings-close]').forEach((button) => {
        button.addEventListener('click', () => dialog.close());
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    dialog.addEventListener('close', () => {
        const url = new URL(window.location.href);
        url.searchParams.delete('modal');
        url.searchParams.delete('id');
        window.history.replaceState({}, '', url);
    });

    if (dialog.dataset.open === 'true') {
        dialog.showModal();
    }
});

document.querySelectorAll('[data-settings-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const modalName = button.dataset.settingsOpen;
        const dialog = Array.from(settingsDialogs)
            .find((item) => item.dataset.settingsModal === modalName);

        dialog?.showModal();
    });
});

document.querySelectorAll('[data-settings-delete]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Hapus ruangan ini?')) {
            event.preventDefault();
        }
    });
});
