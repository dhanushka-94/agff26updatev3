(function () {
    document.querySelectorAll('[data-toggle-node]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const item = btn.closest('.tree-item');
            item.classList.toggle('open');
            const icon = btn.querySelector('i');
            icon.className = item.classList.contains('open') ? 'bi bi-chevron-down' : 'bi bi-chevron-right';
        });
    });

    document.getElementById('treeSearch')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('#treeRoot .tree-item, #treeRoot .contact-row').forEach((el) => {
            if (!q) {
                el.style.display = '';
                return;
            }
            const self = (el.dataset.label || '').includes(q);
            const child = [...el.querySelectorAll('[data-label]')].some((c) => (c.dataset.label || '').includes(q));
            el.style.display = self || child ? '' : 'none';
            if (self || child) el.classList.add('open');
        });
    });

    const page = document.getElementById('hierarchyPage');
    if (!page || !window.Sortable || !window.AgriStaff) return;

    const canEditRefs = page.dataset.canEditRefs === '1';
    const canEditContacts = page.dataset.canEditContacts === '1';
    const dndUrl = page.dataset.dndUrl;

    if (canEditRefs) {
        document.querySelectorAll('.sortable-level').forEach((list) => {
            Sortable.create(list, {
                handle: '.drag-handle',
                animation: 150,
                draggable: '.tree-item',
                ghostClass: 'sortable-ghost',
                onEnd: async (evt) => {
                    if (evt.from !== evt.to) return;
                    const ids = [...evt.to.children].map((el) => Number(el.dataset.id)).filter((id) => id > 0);
                    if (!ids.length) return;
                    try {
                        await AgriStaff.postJson(dndUrl, { item_type: list.dataset.type, ordered_ids: ids });
                    } catch (err) {
                        alert(err.message);
                        location.reload();
                    }
                }
            });
        });
    }

    if (canEditContacts) {
        document.querySelectorAll('.sortable-contacts').forEach((list) => {
            Sortable.create(list, {
                group: 'unit-contacts',
                handle: '.drag-handle',
                animation: 150,
                draggable: '.contact-row',
                ghostClass: 'sortable-ghost',
                onEnd: async (evt) => {
                    const dest = evt.to;
                    try {
                        await AgriStaff.postJson(dndUrl, {
                            item_type: 'contact',
                            moved_id: Number(evt.item.dataset.id),
                            ordered_ids: AgriStaff.idsFrom(dest),
                            target: {
                                department_id: dest.dataset.departmentId || null,
                                institute_id: dest.dataset.instituteId || null,
                                station_id: dest.dataset.stationId || null,
                                unit_id: dest.dataset.unitId || null,
                            }
                        });
                        [...dest.children].forEach((row, i) => {
                            const pill = row.querySelector('.order-pill');
                            if (pill) pill.textContent = i + 1;
                        });
                    } catch (err) {
                        alert(err.message);
                        location.reload();
                    }
                }
            });
        });
    }
})();
