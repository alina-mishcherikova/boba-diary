const initDrinkLogSearch = () => {
    const store = document.querySelector('[data-log-store]');
    const drink = document.querySelector('[data-log-drink]');
    const storeInput = document.querySelector('#drink_log_store_search');
    const drinkInput = document.querySelector('#drink_log_drink_search');
    const storeResults = document.querySelector('[data-store-results]');
    const drinkResults = document.querySelector('[data-drink-results]');
    const endpoint = document.querySelector('[data-suggestion-url]')?.dataset.suggestionUrl;

    if (!store || !drink || !storeInput || !drinkInput || !endpoint) return;
    store.required = false;
    drink.required = false;

    const search = (input, select, results, type) => {
        let timer;
        let request;

        const loadResults = () => {
            clearTimeout(timer);
            request?.abort();
            timer = setTimeout(async () => {
                request = new AbortController();
                const params = new URLSearchParams({ type, q: input.value });
                if (type === 'drink') params.set('store', store.value);

                try {
                    const response = await fetch(`${endpoint}?${params}`, { signal: request.signal });
                    const matches = await response.json();
                    results.replaceChildren(...matches.map((match) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = match.label;
                        button.addEventListener('click', () => {
                            select.value = match.id;
                            input.value = match.label;
                            results.hidden = true;
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                        return button;
                    }));
                    results.hidden = matches.length === 0;
                } catch (error) {
                    if (error.name !== 'AbortError') results.hidden = true;
                }
            }, input.value ? 300 : 0);
        };

        input.addEventListener('focus', loadResults);
        input.addEventListener('input', () => {
            select.value = '';
            results.hidden = true;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            loadResults();
        });
    };

    search(storeInput, store, storeResults, 'store');
    search(drinkInput, drink, drinkResults, 'drink');

    store.addEventListener('change', () => {
        drink.value = '';
        drinkInput.value = '';
        drinkInput.disabled = !store.value;
        drinkInput.placeholder = store.value ? 'Search drinks…' : 'Choose a store first';
        drinkResults.hidden = true;
    });

    if (store.value) storeInput.value = store.selectedOptions[0].textContent.trim();
    if (drink.value) drinkInput.value = drink.selectedOptions[0].textContent.trim();
    drinkInput.disabled = !store.value;

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.drink-log-select')) {
            storeResults.hidden = true;
            drinkResults.hidden = true;
        }
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDrinkLogSearch, { once: true });
} else {
    initDrinkLogSearch();
}
