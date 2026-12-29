(function () {
    const button = document.querySelector('[data-copy-docs]');
    const box = document.getElementById('apiCopyDocs');
    const status = document.querySelector('[data-copy-status]');
    if (!button || !box) return;

    const showStatus = (text) => {
        if (!status) return;
        status.hidden = false;
        status.textContent = text;
    };

    const fallbackCopy = () => {
        box.focus();
        box.select();
        box.setSelectionRange(0, box.value.length);
        return document.execCommand('copy');
    };

    button.addEventListener('click', async () => {
        const text = box.value;
        let copied = false;
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(text);
                copied = true;
            }
        } catch (err) {
            copied = false;
        }
        if (!copied) {
            try {
                copied = fallbackCopy();
            } catch (err) {
                copied = false;
            }
        }
        if (copied) {
            showStatus('Copied to clipboard.');
            button.textContent = 'Copied';
            setTimeout(() => {
                button.textContent = 'Copy documentation';
            }, 1800);
            return;
        }
        fallbackCopy();
        showStatus('The full document is selected. Press Ctrl+C to copy.');
    });
})();
