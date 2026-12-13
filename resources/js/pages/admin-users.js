const roleSelect = document.getElementById('roleSelect');
const mitraField = document.getElementById('mitraField');

if (roleSelect && mitraField) {
    const updateMitraField = () => {
        mitraField.style.display = roleSelect.value.startsWith('mitra') ? 'block' : 'none';
    };

    roleSelect.addEventListener('change', updateMitraField);
    updateMitraField();
}
