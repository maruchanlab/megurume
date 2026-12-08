document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-receipt-confirm], [data-receipt-close]');
    if (!button) {
        return;
    }

    if (button.hasAttribute('data-receipt-close')) {
        button.closest('dialog').close();
        return;
    }

    const detail = button.closest('[data-detail-content]');
    const confirmation = detail.querySelector('#' + button.dataset.receiptConfirm);
    if (button.dataset.receiptConfirm === 'reject-dialog') {
        const comment = detail.querySelector('#rejection_comment');
        if (comment.value.trim() === '') {
            detail.querySelector('#reject-form').requestSubmit();
            return;
        }
        confirmation.querySelector('#reject-comment-preview').textContent = comment.value;
    }

    confirmation.showModal();
});
