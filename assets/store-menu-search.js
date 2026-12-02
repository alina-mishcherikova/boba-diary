const initStoreMenuSearch = () => {
    const dialog = document.querySelector('[data-menu-drink-dialog]');
    if (!dialog) return;

    const openButton = document.querySelector('[data-open-menu-drink]');
    const searchBox = dialog.querySelector('[data-menu-drink-search]');
    const input = searchBox.querySelector('[data-menu-drink-input]');
    const results = searchBox.querySelector('[data-menu-drink-results]');
    const selectedMessage = searchBox.querySelector('[data-menu-drink-selected]');
    const fallback = dialog.querySelector('[data-menu-drink-fallback]');
    const select = fallback.querySelector('select');
    const form = dialog.querySelector('[data-menu-drink-form]');
    let timer;
    let request;

    searchBox.hidden = false;
    fallback.hidden = true;
    select.required = false;

    const openDialog = () => {
        dialog.showModal();
        input.focus();
    };

    const closeDialog = () => dialog.close();

    openButton?.addEventListener('click', openDialog);
    dialog.querySelectorAll('[data-close-menu-drink]').forEach((button) => {
        button.addEventListener('click', closeDialog);
    });

    input.addEventListener('input', () => {
        select.value = '';
        selectedMessage.textContent = '';
        results.hidden = true;
        clearTimeout(timer);
        request?.abort();

        const query = input.value.trim();
        if (!query) return;

        timer = setTimeout(async () => {
            request = new AbortController();
            try {
                const url = `${searchBox.dataset.url}?q=${encodeURIComponent(query)}`;
                const response = await fetch(url, {signal: request.signal});
                if (!response.ok) throw new Error('Search failed');
                const drinks = await response.json();

                results.replaceChildren();
                drinks.forEach((drink) => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'menu-drink-option';
                    option.setAttribute('role', 'option');
                    option.textContent = drink.label;
                    option.addEventListener('click', () => {
                        select.value = String(drink.id);
                        input.value = drink.label;
                        selectedMessage.textContent = `Selected: ${drink.label}`;
                        results.hidden = true;
                    });
                    results.append(option);
                });

                if (drinks.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'menu-drink-no-results';
                    empty.textContent = 'No existing drinks found.';
                    results.append(empty);
                }

                results.hidden = false;
            } catch (error) {
                if (error.name !== 'AbortError') results.hidden = true;
            }
        }, 250);
    });

    form.addEventListener('submit', (event) => {
        if (select.value) return;
        event.preventDefault();
        selectedMessage.textContent = 'Choose a drink from the search results first.';
        input.focus();
    });

    if (dialog.hasAttribute('open')) input.focus();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStoreMenuSearch, {once: true});
} else {
    initStoreMenuSearch();
}
