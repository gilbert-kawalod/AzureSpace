const reservationDialogs = document.querySelectorAll('[data-reservation-modal]');
const createDialog = document.querySelector('[data-reservation-modal="create"]');
const reservationOpenButton = document.querySelector('[data-reservation-open]');

reservationDialogs.forEach((dialog) => {
    dialog.querySelectorAll('[data-reservation-close]').forEach((button) => {
        button.addEventListener('click', () => dialog.close());
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    dialog.addEventListener('close', () => {
        const url = new URL(window.location.href);
        const hadEdit = url.searchParams.has('edit');
        const hadCreate = url.searchParams.has('create');
        url.searchParams.delete('edit');
        url.searchParams.delete('create');

        if (hadEdit || hadCreate) {
            window.history.replaceState({}, '', url);
        }
    });

    if (dialog.dataset.open === 'true') {
        dialog.showModal();
    }
});

reservationOpenButton?.addEventListener('click', () => createDialog?.showModal());

if (createDialog) {
    const roomSelect = createDialog.querySelector('[data-reservation-room]');
    const dateSelect = createDialog.querySelector('[data-reservation-date]');
    const startSelect = createDialog.querySelector('[data-reservation-start]');
    const endSelect = createDialog.querySelector('[data-reservation-end]');
    const totalDisplay = createDialog.querySelector('[data-reservation-total]');
    const startTimes = Array.from(startSelect.options)
        .map((option) => option.value)
        .filter(Boolean);
    const endTimes = Array.from(endSelect.options)
        .map((option) => option.value)
        .filter(Boolean);

    function updateStartTimes() {
        const previousStart = startSelect.value;
        const now = new Date();
        const today = [
            now.getFullYear(),
            String(now.getMonth() + 1).padStart(2, '0'),
            String(now.getDate()).padStart(2, '0'),
        ].join('-');
        const currentTime = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
        const selectedDate = dateSelect.value;
        const availableStartTimes = startTimes.filter((time) => {
            if (selectedDate < today) return false;
            return selectedDate !== today || time > currentTime;
        });

        startSelect.replaceChildren(new Option('Pilih jam mulai', ''));
        availableStartTimes.forEach((time) => {
            startSelect.add(new Option(time, time));
        });

        startSelect.value = availableStartTimes.includes(previousStart)
            ? previousStart
            : (availableStartTimes[0] ?? '');
    }

    function updateEndTimes() {
        const selectedStart = startSelect.value;
        const previousEnd = endSelect.value;
        const availableEndTimes = selectedStart
            ? endTimes.filter((time) => time > selectedStart)
            : [];

        endSelect.replaceChildren(new Option('Pilih jam selesai', ''));
        availableEndTimes.forEach((time) => {
            endSelect.add(new Option(time, time));
        });

        endSelect.value = availableEndTimes.includes(previousEnd)
            ? previousEnd
            : (availableEndTimes[0] ?? '');
    }

    function updateTotal() {
        const selectedRoom = roomSelect.selectedOptions[0];
        const ratePerHour = Number(selectedRoom?.dataset.rate ?? 0);
        const startHour = Number(startSelect.value.slice(0, 2));
        const endHour = Number(endSelect.value.slice(0, 2));
        const total = startSelect.value && endSelect.value
            ? ratePerHour * Math.max(endHour - startHour, 0)
            : 0;

        totalDisplay.textContent = `Rp ${new Intl.NumberFormat('id-ID').format(total)}`;
    }

    startSelect.addEventListener('change', () => {
        updateEndTimes();
        updateTotal();
    });
    dateSelect.addEventListener('change', () => {
        updateStartTimes();
        updateEndTimes();
        updateTotal();
    });
    endSelect.addEventListener('change', updateTotal);
    roomSelect.addEventListener('change', updateTotal);

    updateStartTimes();
    updateEndTimes();
    updateTotal();
}

document.querySelectorAll('[data-reservation-cancel]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm('Batalkan reservasi ini?')) {
            event.preventDefault();
        }
    });
});
