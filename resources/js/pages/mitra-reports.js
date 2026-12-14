const periodSelect = document.getElementById('periodSelect');
const customDateRange = document.getElementById('customDateRange');

if (periodSelect && customDateRange) {
    const updateCustomDateRange = (submit = false) => {
        const isCustom = periodSelect.value === 'kustom';
        customDateRange.style.display = isCustom ? 'flex' : 'none';
        if (submit && !isCustom) document.getElementById('filterForm').requestSubmit();
    };

    updateCustomDateRange();
    periodSelect.addEventListener('change', () => updateCustomDateRange(true));
}
