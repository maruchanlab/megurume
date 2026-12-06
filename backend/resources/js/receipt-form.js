const imageInput = document.getElementById('image');
const photo = document.getElementById('photo');
const preview = document.getElementById('preview');
function updatePhoto() {
    if (preview.hasAttribute('src')) {
        URL.revokeObjectURL(preview.src);
        preview.removeAttribute('src');
    }
    const file = imageInput.files[0];
    photo.hidden = !file;
    if (file) preview.src = URL.createObjectURL(file);
}
imageInput.addEventListener('change', updatePhoto);
document.getElementById('clear-photo').addEventListener('click', () => {
    imageInput.value = '';
    updatePhoto();
    imageInput.focus();
});
const picker = document.getElementById('store-picker');
if (picker) {
    const search = document.getElementById('store-search');
    const summary = picker.querySelector('summary');
    const selected = document.getElementById('selected-store');
    const empty = document.getElementById('no-match');
    const radios = Array.from(picker.querySelectorAll('input[type="radio"]'));
    const normalize = value => value.normalize('NFKC').trim().toLowerCase();

    function updateSelection() {
        const store = radios.find(radio => radio.checked);
        selected.textContent = store ? store.labels[0].textContent.trim() : '店舗を選択してください';
    }

    function filterStores() {
        const query = normalize(search.value);
        const exact = radios.filter(radio => normalize(radio.dataset.name) === query);
        let count = 0;
        for (const radio of radios) {
            const matches = normalize(radio.dataset.name).includes(query);
            radio.closest('[data-store-row]').hidden = !matches;
            if (matches) count++;
            radio.checked = matches && exact.length === 1 && radio === exact[0];
        }
        empty.hidden = count !== 0;
        updateSelection();
    }

    search.hidden = false;
    updateSelection();
    search.addEventListener('input', filterStores);
    picker.addEventListener('toggle', () => {
        if (picker.open) {
            search.value = '';
            radios.forEach(radio => { radio.closest('[data-store-row]').hidden = false; });
            empty.hidden = true;
            search.focus();
        }
    });
    for (const radio of radios) {
        radio.addEventListener('change', updateSelection);
        radio.addEventListener('click', () => {
            updateSelection();
            picker.open = false;
            summary.focus();
        });
    }
}

const back = document.getElementById('back');
const source = document.referrer && new URL(document.referrer);
if (source && source.origin === location.origin && source.pathname !== location.pathname) {
    back.href = source.href;
    sessionStorage.setItem('receipt-form-back', source.href);
} else if (source && source.origin === location.origin && source.pathname === location.pathname) {
    const previous = sessionStorage.getItem('receipt-form-back');
    if (previous && new URL(previous).origin === location.origin) back.href = previous;
} else {
    sessionStorage.removeItem('receipt-form-back');
}
