document.addEventListener('DOMContentLoaded', () => {
    if (typeof sppRecruiting === 'undefined') return;

    const toggle = document.getElementById('spp-toggle-create-list');
    const createForm = document.getElementById('spp-create-list-form');
    const feedback = document.getElementById('spp-recruiting-feedback');
    const copyShareLink = document.getElementById('spp-copy-share-link');

    if (copyShareLink) {
        const shareLink = document.getElementById('spp-recruiting-share-link');
        const copyStatus = document.getElementById('spp-copy-share-status');
        copyShareLink.hidden = false;
        copyShareLink.addEventListener('click', async () => {
            let copied = false;
            if (navigator.clipboard) {
                try {
                    await navigator.clipboard.writeText(shareLink.value);
                    copied = true;
                } catch {
                    // A browser can deny clipboard access. Select the link below.
                }
            }
            if (!copied) {
                shareLink.focus();
                shareLink.select();
                try {
                    copied = document.execCommand('copy');
                } catch {
                    // The selected text can be copied manually.
                }
            }
            copyStatus.hidden = false;
            copyStatus.textContent = copied ? sppRecruiting.i18n.copied : sppRecruiting.i18n.copyManually;
        });
    }

    const showFeedback = (message, isError = false) => {
        if (!feedback) return;
        feedback.className = 'spp-notice ' + (isError ? 'spp-notice-error' : 'spp-notice-success');
        feedback.hidden = false;
        feedback.textContent = message;
    };

    const send = async (button, action, body, onSuccess, onError = (message) => showFeedback(message, true)) => {
        body.set('action', action);
        body.set('nonce', sppRecruiting.nonce);
        button.disabled = true;
        try {
            const response = await fetch(sppRecruiting.ajaxUrl, { method: 'POST', body });
            const {success, data} = await response.json();
            if (!response.ok || !success) {
                onError(data?.message || sppRecruiting.i18n.error);
                return;
            }
            onSuccess(data);
        } catch {
            onError(sppRecruiting.i18n.error);
        } finally {
            button.disabled = false;
        }
    };

    if (toggle && createForm) {
        toggle.addEventListener('click', () => {
            createForm.hidden = !createForm.hidden;
            toggle.setAttribute('aria-expanded', String(!createForm.hidden));
            if (!createForm.hidden) createForm.elements.namedItem('name').focus();
        });

        createForm.addEventListener('submit', (event) => {
            event.preventDefault();
            send(createForm.querySelector('[type="submit"]'), 'spp_create_recruiting_list', new FormData(createForm), (data) => {
                const url = new URL(window.location.href);
                url.searchParams.set('list_id', String(data.list_id));
                window.location.assign(url);
            });
        });
    }

    const addForm = document.getElementById('spp-add-to-list-form');
    if (addForm) {
        const status = document.getElementById('spp-add-to-list-msg');
        addForm.addEventListener('submit', (event) => {
            event.preventDefault();
            status.textContent = '';
            send(addForm.querySelector('[type="submit"]'), 'spp_add_player_to_list', new FormData(addForm),
                () => { status.textContent = sppRecruiting.i18n.added; },
                (message) => { status.textContent = message; });
        });
    }

    document.querySelectorAll('.spp-save-list-notes, .spp-remove-from-list').forEach((button) => {
        button.addEventListener('click', () => {
            const row = button.closest('tr');
            const listId = Number(button.dataset.listId);
            const body = new FormData();
            body.set('list_id', String(listId));
            body.set('player_id', button.dataset.playerId);

            if (button.classList.contains('spp-save-list-notes')) {
                body.set('notes', row.querySelector('.spp-list-notes-input').value);
                send(button, 'spp_update_list_player_notes', body, () => showFeedback(sppRecruiting.i18n.saved));
                return;
            }

            send(button, 'spp_remove_player_from_list', body, () => {
                const table = row.closest('table');
                row.remove();
                const count = table.tBodies[0].rows.length;
                const countLabel = document.querySelector('[data-spp-list-count="' + listId + '"]');
                if (countLabel) countLabel.textContent = String(count);
                if (count === 0) {
                    table.hidden = true;
                    document.getElementById('spp-recruiting-empty').hidden = false;
                }
                showFeedback(sppRecruiting.i18n.removed);
            });
        });
    });
});
