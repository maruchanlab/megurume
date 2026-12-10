function showRestaurantPhotoError(message = '') {
    const photoModal = document.getElementById('photoModal');
    const id = photoModal && !photoModal.hidden ? 'restaurant-photo-modal-error' : 'restaurant-photo-error';
    for (const error of document.querySelectorAll('[data-restaurant-photo-error]')) {
        error.textContent = error.id === id ? message : '';
        error.hidden = error.textContent === '';
    }
}

function showRestaurantPhotoStatus(message = '') {
    const photoModal = document.getElementById('photoModal');
    const id = photoModal && !photoModal.hidden ? 'restaurant-photo-modal-status' : 'restaurant-photo-status';
    for (const status of document.querySelectorAll('[data-restaurant-photo-status]')) {
        status.textContent = status.id === id ? message : '';
        status.hidden = status.textContent === '';
    }
}

function validateRestaurantPhoto(file) {
    if (file.size > 5 * 1024 * 1024) {
        showRestaurantPhotoError('写真は1枚5 MiB以内で選んでください。');
        return false;
    }

    if (file.type && ! ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        showRestaurantPhotoError('JPEG・PNG・WebP形式の写真を選んでください。');
        return false;
    }

    showRestaurantPhotoError();
    return true;
}

let restaurantPhotoPrepSeq = 0;

function cancelRestaurantPhotoPreparation() {
    restaurantPhotoPrepSeq++;
    showRestaurantPhotoStatus();
}

async function prepareRestaurantPhoto(file) {
    const seq = ++restaurantPhotoPrepSeq;
    showRestaurantPhotoError();

    if (typeof window.compressImageFile !== 'function') {
        return validateRestaurantPhoto(file) ? file : null;
    }

    showRestaurantPhotoStatus('写真を最適化しています…');
    try {
        const result = await window.compressImageFile(file, {
            allowedTypes: ['image/jpeg', 'image/png', 'image/webp'],
            maxBytes: 5 * 1024 * 1024,
            targetBytes: Math.round(1.5 * 1024 * 1024),
            maxDimension: 1920,
            outputType: 'auto',
            invalidTypeMessage: 'JPEG・PNG・WebP形式の写真を選んでください。',
            tooLargeMessage: '写真は1枚5 MiB以内で選んでください。',
        });

        if (seq !== restaurantPhotoPrepSeq) {
            return null;
        }

        return result.file;
    } catch (error) {
        if (seq !== restaurantPhotoPrepSeq) {
            return null;
        }
        showRestaurantPhotoError(error instanceof Error ? error.message : '写真の処理に失敗しました。');
        return null;
    } finally {
        if (seq === restaurantPhotoPrepSeq) {
            showRestaurantPhotoStatus();
        }
    }
}
