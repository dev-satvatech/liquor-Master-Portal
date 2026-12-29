// API keys: change a label, and pause or resume a key, without a page reload. Uses jQuery.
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

    // A label that is being edited in the same row stays open
    const update = ($row, result, saved) => {
        $.each(result.cells, (name, html) => {
            const editing = name === 'label' && name !== saved && !cell($row, name).find('form').prop('hidden');
            if (!editing) cell($row, name).html(html);
        });
        $('[data-key-history]').html(result.history);
        cell($row, saved).find(saved === 'label' ? '[data-label-edit]' : '[data-key-toggle]').trigger('focus');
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

    $(document).on('submit', '[data-key-form]', (event) => {
        event.preventDefault();
        const $form = $(event.currentTarget);
        const $row = $form.closest('[data-key-row]');
        const $button = $form.find('button').first();
        const changed = $form.closest('[data-key-cell]').data('keyCell');
        if ($row.data('saving')) return;
        if ($form.data('ask') && !window.confirm($form.data('ask'))) return;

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
                } else if (response.status === 409 && result?.cells) {
                    update($row, result, changed);
                    showToast(result.message, true);
                } else {
                    showToast(MESSAGES[response.status] ?? 'Something went wrong. Try again.', true);
                }
            });
    });
});
