const imageInput = document.getElementById('image');
const photo = document.getElementById('photo');
const preview = document.getElementById('preview');
const photoStatus = document.getElementById('receipt-photo-status');
const photoError = document.getElementById('receipt-photo-error');
const submitButton = imageInput.form ? imageInput.form.querySelector('button[type="submit"]') : null;
const initiallyDisabled = submitButton ? submitButton.disabled : false;
let photoSelectionSeq = 0;

function setPhotoMessage(element, message) {
    if (!element) return;
    element.textContent = message;
    element.hidden = message === '';
}

function showPhotoPreview(file) {
    if (preview.hasAttribute('src')) {
        URL.revokeObjectURL(preview.src);
        preview.removeAttribute('src');
    }
    photo.hidden = !file;
    if (file) preview.src = URL.createObjectURL(file);
}

async function handlePhotoChange() {
    const seq = ++photoSelectionSeq;
    setPhotoMessage(photoError, '');
    setPhotoMessage(photoStatus, '');

    const file = imageInput.files[0];
    if (!file) {
        if (submitButton && !initiallyDisabled) submitButton.disabled = false;
        showPhotoPreview(null);
        return;
    }

    if (typeof window.compressImageFile !== 'function') {
        if (submitButton && !initiallyDisabled) submitButton.disabled = false;
        showPhotoPreview(file);
        return;
    }

    if (submitButton && !initiallyDisabled) submitButton.disabled = true;
    setPhotoMessage(photoStatus, '写真を最適化しています…');

    try {
        const result = await window.compressImageFile(file, {
            allowedTypes: ['image/jpeg', 'image/png'],
            maxBytes: 2 * 1024 * 1024,
            targetBytes: Math.round(1.5 * 1024 * 1024),
            maxDimension: 2000,
            outputType: 'image/jpeg',
            invalidTypeMessage: 'JPEG・PNG形式の写真を選んでください。',
            tooLargeMessage: '写真は2 MiB以内で選んでください。',
        });

        if (seq !== photoSelectionSeq) return;

        if (result.compressed && typeof DataTransfer !== 'undefined') {
            const data = new DataTransfer();
            data.items.add(result.file);
            imageInput.files = data.files;
        }

        showPhotoPreview(result.file);
    } catch (error) {
        if (seq !== photoSelectionSeq) return;
        imageInput.value = '';
        showPhotoPreview(null);
        setPhotoMessage(photoError, error instanceof Error ? error.message : '写真の処理に失敗しました。');
    } finally {
        if (seq === photoSelectionSeq) {
            setPhotoMessage(photoStatus, '');
            if (submitButton && !initiallyDisabled) submitButton.disabled = false;
        }
    }
}

imageInput.addEventListener('change', handlePhotoChange);
document.getElementById('clear-photo').addEventListener('click', () => {
    photoSelectionSeq++;
    imageInput.value = '';
    setPhotoMessage(photoStatus, '');
    setPhotoMessage(photoError, '');
    if (submitButton && !initiallyDisabled) submitButton.disabled = false;
    showPhotoPreview(null);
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
