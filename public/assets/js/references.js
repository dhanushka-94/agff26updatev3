(function () {
    const list = document.getElementById('refSort');
    if (!list || !window.Sortable || !window.AgriStaff) return;
    Sortable.create(list, {
        handle: '.drag-handle',
        animation: 150,
        ghostClass: 'sortable-ghost',
        onEnd: async () => {
            try {
                await AgriStaff.postJson(list.dataset.reorderUrl, {
                    table: list.dataset.table,
                    ordered_ids: AgriStaff.idsFrom(list),
                });
                [...list.querySelectorAll('tr')].forEach((row, i) => {
                    const pill = row.querySelector('.order-pill');
                    if (pill) pill.textContent = i + 1;
                });
            } catch (err) {
                alert(err.message);
                location.reload();
            }
        }
    });
})();
