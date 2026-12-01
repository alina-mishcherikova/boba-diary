const store = document.querySelector('[data-log-store]');
const drink = document.querySelector('[data-log-drink]');

if (store && drink) {
    const updateDrinks = () => {
        let available = false;
        for (const option of drink.options) {
            if (!option.value) {
                continue;
            }

            const matchesStore = option.dataset.storeId === store.value;
            option.disabled = option.hidden = !matchesStore;
            available ||= matchesStore;
        }

        if (drink.selectedOptions[0]?.disabled) {
            drink.value = '';
        }

        drink.options[0].textContent = !store.value
            ? 'Choose a store first'
            : available ? 'Choose a drink' : 'No drinks available at this store';
        drink.disabled = !available;
    };

    store.addEventListener('change', updateDrinks);
    updateDrinks();
}
