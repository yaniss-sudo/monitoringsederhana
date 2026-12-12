(() => {
    const form = document.getElementById('voucherForm');
    const input = document.getElementById('voucherCode');
    const clear = document.getElementById('clearCode');
    const counter = document.getElementById('codeCounter');
    const error = document.getElementById('codeError');
    const errorText = document.getElementById('codeErrorText');
    const button = document.getElementById('submitButton');
    const submitText = document.getElementById('submitText');
    const submitIcon = document.getElementById('submitIcon');

    if (!form || !input) return;

    const updateInputState = () => {
        const length = input.value.length;
        counter.textContent = `${length}/16`;
        clear.classList.toggle('visible', length > 0);
        input.setAttribute('aria-invalid', error.hidden ? 'false' : 'true');

        // Sinkronkan energi sinyal 3D sesuai panjang kode yang diketik
        window.dispatchEvent(new CustomEvent('axen:voucher-progress', {
            detail: { ratio: Math.min(1, length / 16), length }
        }));
    };

    const showError = (message) => {
        errorText.textContent = message;
        error.hidden = false;
        input.setAttribute('aria-invalid', 'true');
        input.focus();
    };

    const hideError = () => {
        error.hidden = true;
        input.setAttribute('aria-invalid', 'false');
    };

    input.addEventListener('input', () => {
        const start = input.selectionStart;
        const before = input.value;
        input.value = before.toUpperCase().replace(/\s+/g, '');
        if (start !== null) input.setSelectionRange(start, start);
        hideError();
        updateInputState();
    });

    clear.addEventListener('click', () => {
        input.value = '';
        hideError();
        updateInputState();
        input.focus();
    });

    form.addEventListener('submit', (event) => {
        input.value = input.value.trim().toUpperCase();
        if (!input.value) {
            event.preventDefault();
            showError('Masukkan kode voucher terlebih dahulu.');
            return;
        }
        if (input.value.length > 16) {
            event.preventDefault();
            showError('Kode voucher maksimal 16 karakter.');
            return;
        }

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        submitIcon.hidden = true;

        const spinner = document.createElement('span');
        spinner.className = 'spinner';
        spinner.setAttribute('aria-hidden', 'true');
        button.insertBefore(spinner, submitText);
        submitText.textContent = 'Memeriksa voucher...';

        window.dispatchEvent(new CustomEvent('axen:voucher-submitting'));
    });

    updateInputState();
})();
