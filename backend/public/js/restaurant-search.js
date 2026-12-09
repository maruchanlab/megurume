const filters = document.getElementById('restaurant-filters');
const results = document.getElementById('restaurant-results');
const restaurantList = document.getElementById('restaurant-list');
const searchError = document.getElementById('restaurant-search-error');
const keyword = document.getElementById('restaurant-keyword');
let pendingSearch;
let searchTimer;

async function updateResults() {
    const request = new AbortController();
    pendingSearch = request;
    results.setAttribute('aria-busy', 'true');

    const url = new URL(filters.action);
    for (const [name, value] of new FormData(filters)) {
        if (value !== '' && !(name === 'sort' && value === 'newest')) {
            url.searchParams.append(name, value);
        }
    }

    searchError.hidden = true;
    try {
        const response = await fetch(url, {
            signal: request.signal,
            headers: { Accept: 'application/json' },
        });

        if (response.redirected) {
            window.location.assign(response.url);
            return;
        }
        if (response.status === 401) {
            window.location.assign(url);
            return;
        }
        if (response.status === 422) {
            const validation = await response.json();
            if (!request.signal.aborted) {
                searchError.textContent = Object.values(validation.errors).flat().join(' ');
                searchError.hidden = false;
            }
            return;
        }
        if (!response.ok) {
            throw new Error('検索結果の取得に失敗しました');
        }

        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const updated = page.getElementById('restaurant-results');
        if (!updated) {
            throw new Error('検索結果がありません');
        }
        if (!request.signal.aborted) {
            results.replaceChildren(...updated.childNodes);
            const recommendations = page.querySelector('[data-recommendations]');
            document.querySelector('[data-recommendations]')?.remove();
            if (recommendations) {
                restaurantList.before(recommendations);
            }
            window.history.replaceState(null, '', url);
        }
    } catch (error) {
        if (!request.signal.aborted) {
            searchError.textContent = '検索結果を更新できませんでした。もう一度検索してください。';
            searchError.hidden = false;
        }
    } finally {
        if (pendingSearch === request) {
            results.removeAttribute('aria-busy');
        }
    }
}

function scheduleSearch(delay) {
    clearTimeout(searchTimer);
    pendingSearch?.abort();
    searchTimer = setTimeout(updateResults, delay);
}

keyword.addEventListener('input', (event) => {
    if (!event.isComposing) {
        scheduleSearch(250);
    }
});
keyword.addEventListener('compositionend', () => scheduleSearch(250));
filters.addEventListener('change', (event) => {
    if (event.target !== keyword) {
        scheduleSearch(0);
    }
});
filters.addEventListener('submit', (event) => {
    event.preventDefault();
    scheduleSearch(0);
});
