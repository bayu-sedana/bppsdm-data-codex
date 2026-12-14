const form = document.querySelector('[data-quarterly-template-availability]');

if (form) {
    const year = form.elements.namedItem('tahun');
    const quarter = form.elements.namedItem('triwulan');
    const previousDownload = form.querySelector('[data-previous-download]');
    const previousButton = previousDownload.querySelector('button');
    const status = form.querySelector('[data-availability-status]');
    let pendingRequest;

    const showPreviousDownload = (available) => {
        previousDownload.hidden = !available;
        previousButton.disabled = !available;
    };

    const checkAvailability = async () => {
        pendingRequest?.abort();
        showPreviousDownload(false);
        status.textContent = '';

        if (!year.validity.valid || !quarter.validity.valid) {
            return;
        }

        pendingRequest = new AbortController();
        const { signal } = pendingRequest;
        const url = new URL(form.dataset.quarterlyTemplateAvailability);
        url.searchParams.set('tahun', year.value);
        url.searchParams.set('triwulan', quarter.value);
        status.textContent = 'Memeriksa data triwulan lalu…';

        try {
            const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
            if (!response.ok) {
                throw new Error('Pemeriksaan ketersediaan gagal.');
            }

            const { available } = await response.json();
            if (!signal.aborted) {
                showPreviousDownload(available === true);
                status.textContent = '';
            }
        } catch {
            if (!signal.aborted) {
                status.textContent = 'Ketersediaan data triwulan lalu gagal diperiksa. Ubah periode atau muat ulang halaman.';
            }
        }
    };

    year.addEventListener('input', checkAvailability);
    quarter.addEventListener('change', checkAvailability);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted || year.value !== year.defaultValue || !quarter.selectedOptions[0]?.defaultSelected) {
            checkAvailability();
        }
    });
}
