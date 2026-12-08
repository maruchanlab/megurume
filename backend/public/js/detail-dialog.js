const detailDialog = document.getElementById('detail-dialog');
const detailTarget = detailDialog.querySelector('[data-detail-target]');
let detailRequest;

detailDialog.addEventListener('close', () => {
    if (!detailDialog.open) {
        detailRequest?.abort();
        detailTarget.replaceChildren();
    }
});

document.addEventListener('click', async (event) => {
    const link = event.target.closest('a[data-open-detail]');
    if (!link || !detailDialog.showModal || event.defaultPrevented
        || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();
    detailRequest?.abort();
    const request = new AbortController();
    detailRequest = request;

    const loading = document.createElement('p');
    loading.setAttribute('role', 'status');
    loading.textContent = '読み込み中';
    detailTarget.replaceChildren(loading);
    detailDialog.showModal();

    try {
        const response = await fetch(link.href, { signal: request.signal });
        if (!response.ok) {
            throw new Error('Unable to load the detail page');
        }

        const detail = new DOMParser().parseFromString(await response.text(), 'text/html')
            .querySelector('[data-detail-content]');
        if (!detail) {
            throw new Error('Detail content is missing');
        }

        if (!request.signal.aborted && detailDialog.open) {
            detailTarget.replaceChildren(detail);
        }
    } catch (error) {
        if (!request.signal.aborted) {
            window.location.assign(link.href);
        }
    }
});
