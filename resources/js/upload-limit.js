const checkFile = (input) => {
    const target = input.dataset.uploadErrorTarget
        ? document.querySelector(input.dataset.uploadErrorTarget)
        : null;
    const limitKb = Number(input.dataset.maxKb ?? 0);
    const file = input.files?.[0] ?? null;

    if (!limitKb || !file || file.size <= limitKb * 1024) {
        input.setCustomValidity('');

        if (target) {
            target.textContent = '';
            target.hidden = true;
        }

        return;
    }

    const message = input.dataset.maxMessage ?? '';

    input.setCustomValidity(message);

    if (target) {
        target.textContent = message;
        target.hidden = false;
    }
};

const initUploadLimits = () => {
    document.querySelectorAll('input[type="file"][data-max-kb]').forEach((input) => {
        input.addEventListener('change', () => checkFile(input));

        input.form?.addEventListener('reset', () => {
            window.setTimeout(() => checkFile(input), 0);
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUploadLimits);
} else {
    initUploadLimits();
}
