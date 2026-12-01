document.addEventListener('change', event => {
    const input = event.target;
    if (input.matches('[data-catalog-upload]')) {
        const upload = input.closest('.catalog-upload');
        const file = input.files[0];
        const preview = upload.querySelector('[data-catalog-preview]');

        upload.querySelector('[data-catalog-filename]').textContent = file?.name ?? '';

        if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
        if (file && file.type.startsWith('image/')) {
            preview.dataset.objectUrl = URL.createObjectURL(file);
            preview.src = preview.dataset.objectUrl;
            preview.hidden = false;
        } else {
            preview.removeAttribute('src');
            preview.hidden = true;
            delete preview.dataset.objectUrl;
        }
    }
});
