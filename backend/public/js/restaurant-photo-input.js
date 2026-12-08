function showRestaurantPhotoError(message = '') {
    const id = document.getElementById('photoModal').hidden ? 'restaurant-photo-error' : 'restaurant-photo-modal-error';
    for (const error of document.querySelectorAll('[data-restaurant-photo-error]')) {
        error.textContent = error.id === id ? message : '';
        error.hidden = error.textContent === '';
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
