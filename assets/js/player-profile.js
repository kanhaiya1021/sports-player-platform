document.querySelectorAll('.spp-profile-highlight').forEach((highlight) => {
    const video = highlight.querySelector('video');
    const embed = highlight.querySelector('iframe');
    const embedUrl = embed?.getAttribute('src');

    embed?.removeAttribute('src');
    highlight.addEventListener('toggle', () => {
        if (highlight.open) {
            video?.play().catch(() => {});
            if (embed && embedUrl) embed.setAttribute('src', embedUrl);
        } else {
            video?.pause();
            embed?.removeAttribute('src');
        }
    });
});

document.querySelectorAll('[data-player-gallery]').forEach((gallery) => {
    const dialog = gallery.querySelector('dialog');
    if (typeof dialog?.showModal !== 'function') return;

    const photos = [...gallery.querySelectorAll('[data-gallery-photo]')];
    const position = dialog.querySelector('[data-gallery-position-label]');
    const error = dialog.querySelector('[data-gallery-error]');
    const image = new Image();
    image.alt = '';
    image.decoding = 'async';
    error.before(image);
    let current = 0;
    let opener;

    const showPhoto = (index) => {
        current = (index + photos.length) % photos.length;
        const photo = photos[current];
        error.hidden = true;
        image.hidden = false;
        image.src = photo.href;
        position.textContent = photo.dataset.galleryPosition;
    };

    photos.forEach((photo, index) => {
        photo.setAttribute('aria-haspopup', 'dialog');
        photo.addEventListener('click', (event) => {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            opener = photo;
            showPhoto(index);
            dialog.showModal();
        });
    });

    dialog.querySelector('[data-gallery-close]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-gallery-previous]')?.addEventListener('click', () => showPhoto(current - 1));
    dialog.querySelector('[data-gallery-next]')?.addEventListener('click', () => showPhoto(current + 1));

    dialog.addEventListener('keydown', (event) => {
        if (photos.length < 2 || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        showPhoto(current + (event.key === 'ArrowLeft' ? -1 : 1));
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => opener?.focus({preventScroll: true}));
    image.addEventListener('error', () => {
        image.hidden = true;
        error.hidden = false;
    });
});
