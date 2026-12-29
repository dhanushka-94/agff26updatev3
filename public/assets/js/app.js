(function () {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    const sidebar = document.querySelector('.sidebar');
    const backdrop = document.querySelector('.sidebar-backdrop');
    const setMenu = (open) => {
        sidebar?.classList.toggle('open', open);
        document.body.classList.toggle('menu-open', open);
        if (backdrop) backdrop.hidden = !open;
    };
    document.querySelectorAll('[data-menu-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => setMenu(!sidebar?.classList.contains('open')));
    });
    document.querySelectorAll('[data-menu-close]').forEach((btn) => {
        btn.addEventListener('click', () => setMenu(false));
    });
    sidebar?.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 991px)').matches) setMenu(false);
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setMenu(false);
    });

    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.querySelector(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    document.querySelectorAll('[data-phone]').forEach((input) => {
        const hint = input.parentElement.querySelector('[data-phone-hint]');
        const refresh = () => {
            const raw = input.value.trim();
            if (!raw) {
                input.classList.remove('is-invalid-soft');
                if (hint) hint.textContent = 'Optional. Use +94 and 9 digits.';
                return;
            }
            let digits = raw.replace(/\D/g, '');
            if (digits.startsWith('94')) digits = digits.slice(2);
            if (digits.startsWith('0')) digits = digits.slice(1);
            const ok = digits.length === 9;
            input.classList.toggle('is-invalid-soft', !ok);
            if (hint) hint.textContent = ok ? '+94' + digits : 'Enter exactly 9 digits after +94 (' + digits.length + '/9).';
        };
        input.addEventListener('input', refresh);
        refresh();
    });

    const zone = document.querySelector('[data-dropzone]');
    if (zone) {
        const input = document.querySelector(zone.getAttribute('data-dropzone'));
        const label = zone.querySelector('[data-drop-label]');
        const setFile = (file) => {
            if (!file || !input) return;
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            if (label) label.textContent = file.name;
        };
        zone.addEventListener('click', () => input?.click());
        zone.addEventListener('dragover', (e) => { e.preventDefault(); zone.classList.add('dragover'); });
        zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            zone.classList.remove('dragover');
            setFile(e.dataTransfer.files[0]);
        });
        input?.addEventListener('change', () => setFile(input.files[0]));
    }

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.getAttribute('data-confirm') || 'Continue?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.bar-fill[data-pct]').forEach((el) => {
        const pct = Math.max(0, Math.min(100, Number(el.getAttribute('data-pct')) || 0));
        el.style.width = pct + '%';
    });

    async function postJson(url, payload) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) {
            throw new Error(data.message || 'Could not save the new order.');
        }
        return data;
    }

    function idsFrom(list) {
        return [...list.children].map((el) => Number(el.dataset.id)).filter((id) => id > 0);
    }

    window.AgriStaff = { postJson, idsFrom, token };
})();
