document.addEventListener('click', (event) => {
    const openEdit = event.target.closest('#open-user-edit');
    if (openEdit) {
        openEdit.closest('[data-detail-content]').querySelector('#user-edit').showModal();
        return;
    }

    const cancel = event.target.closest('#user-edit [data-cancel]');
    if (cancel) {
        const editor = cancel.closest('#user-edit');
        editor.querySelector('#user-edit-form').reset();
        editor.close();
    }
});

const invalidUserEdit = document.querySelector('#user-edit[data-reopen]');
if (invalidUserEdit) {
    invalidUserEdit.showModal();
    invalidUserEdit.querySelector('[aria-invalid="true"]')?.focus();
}
