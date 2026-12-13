const REDIRECT_DELAY_MS = 3000;

const initFlashPopups = () => {
    const popups = [...document.querySelectorAll('[data-flash-popup]')];

    const showNext = () => {
        const popup = popups.shift();
        if (!popup) return;

        const redirectUrl = popup.dataset.redirectUrl;
        let timer;

        popup.addEventListener('close', () => {
            clearTimeout(timer);
            if (redirectUrl) {
                window.location.assign(redirectUrl);
            } else {
                showNext();
            }
        }, {once: true});

        popup.querySelector('[data-flash-popup-close]')?.addEventListener('click', () => popup.close());
        popup.showModal();

        if (redirectUrl) {
            timer = setTimeout(() => popup.close(), REDIRECT_DELAY_MS);
        }
    };

    showNext();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFlashPopups, {once: true});
} else {
    initFlashPopups();
}
