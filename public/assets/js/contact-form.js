(function () {
    const holder = document.getElementById('contactCascade');
    if (!holder) return;
    const cascade = JSON.parse(holder.getAttribute('data-cascade') || '{}');

    function fillSelect(select, ids, keep) {
        if (!select) return;
        const current = keep || select.value;
        [...select.options].forEach((opt, i) => {
            if (i === 0) return;
            opt.hidden = ids.length > 0 && !ids.includes(Number(opt.value));
        });
        if (current && [...select.options].some((o) => o.value === current && !o.hidden)) {
            select.value = current;
        }
    }

    function refreshCascade() {
        const dept = document.getElementById('department_id')?.value;
        const inst = document.getElementById('institute_id')?.value;
        const station = document.getElementById('regional_station_id')?.value;
        fillSelect(document.getElementById('institute_id'), cascade.institutesByDept?.[dept] || []);
        fillSelect(document.getElementById('regional_station_id'), cascade.stationsByInst?.[inst] || []);
        const units = (cascade.unitsByStation?.[station] || []).concat(cascade.unitsByInst?.[inst] || []);
        fillSelect(document.getElementById('unit_id'), [...new Set(units)]);
        window.AgriStaff?.refreshSearchSelects?.();
    }

    ['department_id', 'institute_id', 'regional_station_id'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', refreshCascade);
    });
    refreshCascade();
})();
