(function () {
    const instances = [];

    function optionLabel(option) {
        return (option.textContent || '').trim();
    }

    function selectedLabel(select) {
        const option = select.options[select.selectedIndex];
        if (!option || option.value === '') {
            return option ? optionLabel(option) || 'Select' : 'Select';
        }
        return optionLabel(option);
    }

    function closeAll(except) {
        instances.forEach((item) => {
            if (item !== except) item.close();
        });
    }

    function enhance(select) {
        if (select.dataset.searchEnhanced === '1' || select.multiple) return;
        select.dataset.searchEnhanced = '1';

        const wrap = document.createElement('div');
        wrap.className = 'search-select' + (select.classList.contains('form-select-sm') ? ' search-select-sm' : '');
        if (select.classList.contains('is-invalid')) wrap.classList.add('is-invalid');

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'search-select-toggle';
        toggle.setAttribute('aria-haspopup', 'listbox');
        toggle.setAttribute('aria-expanded', 'false');

        const menu = document.createElement('div');
        menu.className = 'search-select-menu';
        menu.hidden = true;

        const search = document.createElement('input');
        search.type = 'search';
        search.className = 'form-control search-select-query';
        search.placeholder = 'Search options';
        search.autocomplete = 'off';
        search.setAttribute('aria-label', 'Search options');

        const list = document.createElement('ul');
        list.className = 'search-select-list';
        list.setAttribute('role', 'listbox');

        const empty = document.createElement('div');
        empty.className = 'search-select-empty';
        empty.hidden = true;
        empty.textContent = 'No matching options';

        menu.append(search, list, empty);
        wrap.append(toggle, menu);
        select.classList.add('search-select-native');
        select.parentNode.insertBefore(wrap, select.nextSibling);

        const api = {
            select,
            wrap,
            toggle,
            menu,
            search,
            list,
            empty,
            open() {
                if (select.disabled) return;
                closeAll(api);
                this.render();
                menu.hidden = false;
                wrap.classList.add('open');
                toggle.setAttribute('aria-expanded', 'true');
                search.value = '';
                this.filter('');
                search.focus();
            },
            close() {
                menu.hidden = true;
                wrap.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            },
            sync() {
                toggle.disabled = select.disabled;
                toggle.textContent = selectedLabel(select);
                wrap.classList.toggle('is-invalid', select.classList.contains('is-invalid'));
                wrap.classList.toggle('has-value', Boolean(select.value));
            },
            render() {
                list.innerHTML = '';
                [...select.options].forEach((option) => {
                    if (option.hidden || option.disabled && option.value !== '') return;
                    const item = document.createElement('li');
                    item.className = 'search-select-option';
                    item.setAttribute('role', 'option');
                    item.dataset.value = option.value;
                    item.dataset.label = optionLabel(option).toLowerCase();
                    item.textContent = optionLabel(option) || '—';
                    if (option.value === select.value) {
                        item.classList.add('active');
                        item.setAttribute('aria-selected', 'true');
                    }
                    item.addEventListener('mousedown', (event) => event.preventDefault());
                    item.addEventListener('click', () => {
                        select.value = option.value;
                        select.dispatchEvent(new Event('input', { bubbles: true }));
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        api.sync();
                        api.close();
                        toggle.focus();
                    });
                    list.appendChild(item);
                });
            },
            filter(query) {
                const q = query.trim().toLowerCase();
                let visible = 0;
                list.querySelectorAll('.search-select-option').forEach((item) => {
                    const match = !q || item.dataset.label.includes(q);
                    item.hidden = !match;
                    if (match) visible += 1;
                });
                empty.hidden = visible > 0;
            },
        };

        toggle.addEventListener('click', () => {
            if (menu.hidden) api.open();
            else api.close();
        });
        search.addEventListener('input', () => api.filter(search.value));
        search.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                api.close();
                toggle.focus();
            }
            if (event.key === 'Enter') {
                event.preventDefault();
                const first = [...list.querySelectorAll('.search-select-option')].find((item) => !item.hidden);
                first?.click();
            }
        });
        select.addEventListener('change', () => api.sync());
        select.addEventListener('invalid', () => {
            wrap.classList.add('is-invalid');
            api.open();
        });

        const observer = new MutationObserver(() => {
            api.sync();
            if (!menu.hidden) {
                api.render();
                api.filter(search.value);
            }
        });
        observer.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden', 'disabled', 'class'] });

        api.sync();
        instances.push(api);
    }

    function refreshAll() {
        instances.forEach((item) => {
            item.sync();
            if (!item.menu.hidden) {
                item.render();
                item.filter(item.search.value);
            }
        });
    }

    document.querySelectorAll('select.form-select').forEach(enhance);

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.search-select')) closeAll();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeAll();
    });

    window.AgriStaff = window.AgriStaff || {};
    window.AgriStaff.refreshSearchSelects = refreshAll;
    window.AgriStaff.enhanceSearchSelects = function (root) {
        (root || document).querySelectorAll('select.form-select').forEach(enhance);
    };
})();
