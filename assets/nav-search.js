const initNavigationSearch = () => {
    const searchBox = document.querySelector('.profile-search');
    if (!searchBox) return;

    const input = searchBox.querySelector('[data-search-input]');
    const results = searchBox.querySelector('[data-search-results]');
    let timer;
    let request;

    const search = () => {
        clearTimeout(timer);
        request?.abort();
        timer = setTimeout(async () => {
            request = new AbortController();
            try {
                const url = `${searchBox.dataset.searchUrl}?q=${encodeURIComponent(input.value)}`;
                const response = await fetch(url, { signal: request.signal });
                const matches = await response.json();
                results.replaceChildren(...matches.map((match) => {
                    const link = document.createElement('a');
                    const label = document.createElement('strong');
                    const type = document.createElement('small');
                    link.href = match.url;
                    label.textContent = match.label;
                    type.textContent = match.type;
                    link.append(label, type);
                    return link;
                }));
                results.hidden = matches.length === 0;
            } catch (error) {
                if (error.name !== 'AbortError') results.hidden = true;
            }
        }, input.value ? 300 : 0);
    };

    input.addEventListener('focus', search);
    input.addEventListener('input', search);
    document.addEventListener('click', (event) => {
        if (!searchBox.contains(event.target)) results.hidden = true;
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNavigationSearch, { once: true });
} else {
    initNavigationSearch();
}
