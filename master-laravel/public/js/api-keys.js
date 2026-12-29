// API keys: change a label or the limits, show or copy the full key, and pause or resume a key, without a page reload. Uses jQuery.
// The rows can be replaced by live-list.js, so the events are handled on the document.
jQuery(($) => {
    const $toast = $('[data-toast]');
    const SESSION_ENDED = 'You are no longer signed in. Reload the page and sign in.';
    const MESSAGES = {
        0: 'The server could not be reached. Check your connection and try again.',
        200: SESSION_ENDED, // The sign-in page came back instead of JSON
        401: SESSION_ENDED,
        403: 'You do not have permission to do this.',
        404: 'This key no longer exists. Reload the page.',
        419: SESSION_ENDED,
        429: 'Too many keys were viewed. Wait a minute and try again.',
    };
    let hideToast;

    const showToast = (text, isError = false) => {
        $toast.text(text).toggleClass('is-error', isError).prop('hidden', false);
        clearTimeout(hideToast);
        hideToast = setTimeout(() => $toast.prop('hidden', true), isError ? 8000 : 3000);
    };

    const cell = ($row, name) => $row.find(`[data-key-cell="${name}"]`);

    const editLabel = ($row, open) => {
        const $cell = cell($row, 'label');
        const $form = $cell.find('form');
        $form.find('.field__error').remove();
        $form.find('[name="label"]').removeAttr('aria-invalid aria-describedby');
        $cell.find('[data-label-view]').prop('hidden', open);
        $form.prop('hidden', !open);
        if (open) $form.find('[name="label"]').trigger('focus').trigger('select');
        else $cell.find('[data-label-edit]').trigger('focus');
    };

    const showError = ($form, text) => {
        const id = 'key-label-error';
        $(`#${id}`).remove();
        $('<span class="field__error" role="alert">').attr('id', id).text(text).appendTo($form);
        $form.find('[name="label"]').attr({ 'aria-invalid': 'true', 'aria-describedby': id }).trigger('focus');
    };

    const clearLimitErrors = ($form) => {
        $form.find('.field__error').remove();
        $form.find('[aria-invalid]').each((index, field) => $(field).removeAttr('aria-invalid').attr('aria-describedby', `${field.id}-hint`));
    };

    const showLimitErrors = ($form, errors) => {
        const $fields = $.map(errors, (messages, name) => {
            const $field = $form.find(`[name="${name}"]`);
            const id = `${$field.attr('id')}-error`;
            $('<span class="field__error">').attr('id', id).text(messages[0]).appendTo($field.closest('.field'));
            return $field.attr({ 'aria-invalid': 'true', 'aria-describedby': `${$field.attr('id')}-hint ${id}` });
        });
        $fields[0]?.trigger('focus');
    };

    const FOCUS = { label: '[data-label-edit]', limits: '[data-limits-edit]', actions: '[data-key-toggle]' };

    // A label that is being edited in the same row stays open
    const update = ($row, result, saved) => {
        $.each(result.cells, (name, html) => {
            const editing = name === 'label' && name !== saved && !cell($row, name).find('form').prop('hidden');
            if (!editing) cell($row, name).html(html);
        });
        $('[data-key-history]').html(result.history);
        cell($row, saved).find(FOCUS[saved]).trigger('focus');
    };

    $(document).on('click', '[data-label-edit]', (event) => editLabel($(event.currentTarget).closest('[data-key-row]'), true));

    const closeLabel = (element) => {
        const $row = $(element).closest('[data-key-row]');
        cell($row, 'label').find('form')[0].reset();
        editLabel($row, false);
    };
    $(document).on('click', '[data-label-cancel]', (event) => closeLabel(event.currentTarget));
    $(document).on('keydown', '[data-key-row] [name="label"]', (event) => {
        if (event.key === 'Escape') closeLabel(event.currentTarget);
    });

    // ---------- Limits ----------

    $(document).on('click', '[data-limits-edit]', (event) => {
        const $dialog = cell($(event.currentTarget).closest('[data-key-row]'), 'limits').find('[data-limits-dialog]');
        const $form = $dialog.find('form');
        clearLimitErrors($form);
        $form[0].reset(); // Also after a dialog that was closed with Escape
        $dialog[0].showModal();
    });
    $(document).on('click', '[data-limits-cancel]', (event) => $(event.currentTarget).closest('dialog')[0].close());
    $(document).on('click', '[data-limits-clear]', (event) => {
        const $form = $(event.currentTarget).closest('form');
        clearLimitErrors($form);
        $form.find('input[type="number"]').val('');
    });

    // ---------- Full key ----------
    // It is asked for after a click, and is only on the page as text while it is shown. Never log it.

    const SHOW_SECONDS = 60;

    const hideKey = (text) => {
        clearTimeout($(text).data('hide'));
        $(text).removeClass('is-shown').text($(text).data('masked'));
        const $show = $(text).closest('[data-key-row]').find('[data-key-show]');
        $show.text('Show key').attr({ 'aria-pressed': 'false', 'aria-label': $show.attr('aria-label')?.replace('Hide', 'Show') });
    };

    const showKey = (text, key) => {
        $(text).data('masked', $(text).text()).addClass('is-shown').text(key);
        $(text).data('hide', setTimeout(() => hideKey(text), SHOW_SECONDS * 1000));
        const $show = $(text).closest('[data-key-row]').find('[data-key-show]');
        $show.text('Hide key').attr({ 'aria-pressed': 'true', 'aria-label': $show.attr('aria-label').replace('Show', 'Hide') });
    };

    const fetchKey = ($button) => new Promise((resolve, reject) => {
        $button.prop('disabled', true);
        $.ajax({
            url: $button.data('url'),
            method: 'POST',
            dataType: 'json',
            timeout: 30000,
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
        }).always(() => $button.prop('disabled', false)).done((result) => {
            $('[data-key-history]').html(result.history);
            resolve(result.key);
        }).fail((response) => {
            const text = response.status === 409 ? response.responseJSON?.message : MESSAGES[response.status];
            reject(new Error(text ?? 'Something went wrong. Try again.'));
        });
    });

    // Browsers without the clipboard, such as on a site without HTTPS
    const copyWithField = (key) => {
        const $field = $('<textarea class="sr-only" readonly>').val(key).appendTo('body').trigger('select');
        const copied = document.execCommand('copy');
        $field.remove();
        if (!copied) throw new Error();
    };

    const copy = async (request) => {
        // Safari only allows a copy that starts during the click, so the clipboard waits for the key
        if (navigator.clipboard?.write && window.ClipboardItem) {
            const item = new ClipboardItem({ 'text/plain': request.then((key) => new Blob([key], { type: 'text/plain' })) });
            await navigator.clipboard.write([item]);
        } else {
            copyWithField(await request);
        }
    };

    $(document).on('click', '[data-key-show]', async (event) => {
        const $button = $(event.currentTarget);
        const text = $button.closest('[data-key-row]').find('[data-key-text]')[0];
        if (text.classList.contains('is-shown')) {
            hideKey(text);
            return;
        }
        try {
            showKey(text, await fetchKey($button));
        } catch (error) {
            showToast(error.message, true);
        }
        $button.trigger('focus');
    });

    $(document).on('click', '[data-key-copy]', async (event) => {
        const $button = $(event.currentTarget);
        const text = $button.closest('[data-key-row]').find('[data-key-text]')[0];
        const request = text.classList.contains('is-shown') ? Promise.resolve(text.textContent) : fetchKey($button);
        const copied = copy(request).then(() => true, () => false);

        try {
            await request;
            if (await copied) showToast('The key was copied.');
            else showToast('The browser did not allow copying. Use Show key, then select and copy it.', true);
        } catch (error) {
            showToast(error.message, true);
        }
        $button.trigger('focus');
    });

    // Not left on the page for the back button
    $(window).on('pagehide', () => $('.is-shown[data-key-text]').each((index, text) => hideKey(text)));

    $(document).on('submit', '[data-key-form]', (event) => {
        event.preventDefault();
        const $form = $(event.currentTarget);
        const $row = $form.closest('[data-key-row]');
        const $button = $form.find('button[type="submit"]');
        const changed = $form.closest('[data-key-cell]').data('keyCell');
        if ($row.data('saving')) return;
        if ($form.data('ask') && !window.confirm($form.data('ask'))) return;

        // A number field with other text in it would be sent as empty, which means the default
        const wrong = $form.find('input[type="number"]').get().filter((field) => field.validity.badInput);
        clearLimitErrors($form);
        if (wrong.length) {
            showLimitErrors($form, Object.fromEntries(wrong.map((field) => [field.name, ['Enter a whole number.']])));
            return;
        }

        // The form has the CSRF token
        const data = $form.serialize();
        $row.data('saving', true);
        $button.prop('disabled', true).addClass('is-busy');
        $.ajax({ url: $form.attr('action'), method: 'POST', data, dataType: 'json', timeout: 30000 })
            .always(() => {
                $row.data('saving', false);
                $button.prop('disabled', false).removeClass('is-busy');
            })
            .done((result) => {
                update($row, result, changed);
                showToast(result.message);
            })
            .fail((response) => {
                const result = response.responseJSON;
                if (response.status === 422 && result?.errors?.label) {
                    showError($form, result.errors.label[0]);
                } else if (response.status === 422 && changed === 'limits' && result?.errors) {
                    showLimitErrors($form, result.errors);
                } else if (response.status === 409 && result?.cells) {
                    update($row, result, changed);
                    showToast(result.message, true);
                } else {
                    showToast(MESSAGES[response.status] ?? 'Something went wrong. Try again.', true);
                }
            });
    });
});
